<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

use Exception;
use Sodeker\ThirdParties\Support\Validators\DVValidator;
use Sodeker\ThirdParties\Support\Validators\EmailValidator;
use Sodeker\ThirdParties\Support\Validators\IdentificationNumberFormatter;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\PrepareThirdPartyFromCatalogResult;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

final class PrepareThirdPartyFromCatalogService
{
    /**
     * Estado de los números de identificación ya consultados en esta petición
     * (null = no existe). Un lote los precarga con una sola consulta
     * ({@see self::primeExisting()}) en lugar de una por tercero.
     *
     * @var array<string, array{status: string, search_name: string}|null>
     */
    private array $existingByNumber = [];

    /** @var array<string, int|null> tipos de correo ya resueltos en esta petición */
    private array $emailTypeIds = [];

    public function __construct(
        private readonly ThirdPartyRepositoryInterface $thirdPartyRepository,
        private readonly ResolveThirdPartyCatalogCodesService $resolveCatalogCodesService,
        private readonly ValidateThirdPartyTaxRegimeTypesCombinationService $validateTaxRegimeCombinationService,
        private readonly SharedCatalogRepositoryInterface $catalogs,
    ) {}

    /**
     * Precarga en una sola consulta qué terceros del lote ya existen.
     *
     * @param  iterable<mixed>  $thirdParties
     */
    public function primeExisting(iterable $thirdParties): void
    {
        $numbers = [];
        foreach ($thirdParties as $thirdParty) {
            $number = is_array($thirdParty) ? self::normalizedIdentificationNumber($thirdParty) : '';
            if ($number !== '' && ! array_key_exists($number, $this->existingByNumber)) {
                $numbers[$number] = true;
            }
        }
        if ($numbers === []) {
            return;
        }

        $found = $this->thirdPartyRepository->findStatusesByIdentificationNumbers(array_keys($numbers));
        foreach (array_keys($numbers) as $number) {
            $this->existingByNumber[(string) $number] = $found[(string) $number] ?? null;
        }
    }

    /**
     * Número de identificación como lo guarda Suite: sin espacios y, con tipo de
     * identificación y caracteres válidos para él, con su formato.
     *
     * @param  array<string, mixed>  $thirdParty
     */
    public static function normalizedIdentificationNumber(array $thirdParty): string
    {
        $number = $thirdParty['identification_number'] ?? '';
        $number = is_scalar($number) ? (string) preg_replace('/\s+/', '', trim((string) $number)) : '';
        $type = $thirdParty['identification_type'] ?? null;

        if ($number === '' || ! is_scalar($type) || trim((string) $type) === ''
            || ! IdentificationNumberFormatter::hasValidCharacters($number, trim((string) $type))) {
            return $number;
        }

        return IdentificationNumberFormatter::format($number, trim((string) $type));
    }

    /**
     * Resuelve los códigos de catálogo y aplica las reglas de negocio del tercero.
     * Se llama desde ValidateThirdPartyFromCatalogService con los campos que ya
     * pasaron las reglas de forma: lo que falte o venga mal formado ya tiene su
     * error y aquí simplemente no se resuelve.
     *
     * Un tipo tercero inactivo no se asigna: es un error, salvo que el tercero ya lo
     * tenga (`$keptTypeCodes`, al actualizar).
     *
     * @param  array<string, mixed>  $input
     * @param  list<string>  $keptTypeCodes  códigos de los tipos que ya tiene el tercero
     */
    public function execute(array $input, array $keptTypeCodes = []): PrepareThirdPartyFromCatalogResult
    {
        $errors = [];
        $validated = $this->normalizeCatalogInput($input);

        $identificationNumber = trim((string) ($validated['identification_number'] ?? ''));
        $identificationNumber = preg_replace('/\s+/', '', $identificationNumber) ?? '';

        if ($identificationNumber !== '' && ! empty($validated['identification_type'] ?? null)) {
            try {
                $identificationNumber = IdentificationNumberFormatter::formatAndValidate(
                    $identificationNumber,
                    (string) $validated['identification_type']
                );
            } catch (Exception $e) {
                $errors[] = 'Número de identificación: '.$e->getMessage();
            }
        }

        // Sin tipo de identificación el número es opcional: el tercero se
        // identifica por su razón social o su nombre.
        $validated['identification_number'] = $identificationNumber !== '' ? $identificationNumber : null;

        $existingThirdParty = $identificationNumber !== '' ? $this->existing($identificationNumber) : null;

        if ($existingThirdParty !== null) {
            if ($existingThirdParty['status'] === ThirdPartyStatus::Inactive->value) {
                $errors[] = "Tercero inactivo: {$identificationNumber}, no se puede crear un tercero con ese número de identificación.";
            } else {
                // Ya existe y está vigente: no se crea otro. Quien llama decide si
                // eso es un error (validar) o un tercero que se reutiliza (crear).
                return new PrepareThirdPartyFromCatalogResult(
                    false,
                    ["El tercero ya existe con identificación: {$identificationNumber}"],
                    null,
                    $identificationNumber,
                    true,
                    $existingThirdParty['search_name'],
                );
            }
        }

        $prepared = null;

        if ($existingThirdParty === null) {
            $errorsCountBefore = count($errors);

            // La obligatoriedad de cada campo (según el catálogo de formularios de los
            // tipos de tercero) ya la validó ResolveThirdPartyApiFormRulesService.
            // Aquí solo se resuelven los códigos de catálogo de lo que sí se envió.
            $thirdPartyTypesId = [];
            $kept = array_map(static fn (mixed $code): string => strtoupper(trim((string) $code)), $keptTypeCodes);
            $addedTypeIds = [];
            foreach ($validated['third_party_types'] ?? [] as $code) {
                if (! is_scalar($code)) {
                    $errors[] = 'Cada tipo de tercero debe ser un código.';

                    continue;
                }
                $typeId = $this->resolveCatalogCodesService->resolveThirdPartyTypeId((string) $code);
                if (! $typeId) {
                    $errors[] = "Tipo de tercero no encontrado: {$code}";
                } else {
                    $thirdPartyTypesId[] = $typeId;
                    if (! in_array(strtoupper(trim((string) $code)), $kept, true)) {
                        $addedTypeIds[] = $typeId;
                    }
                }
            }
            foreach ($this->catalogs->inactiveThirdPartyTypes($addedTypeIds) as $description) {
                $errors[] = "El tipo tercero «{$description}» está inactivo: no se puede asignar.";
            }

            if ($thirdPartyTypesId === [] && ! empty($validated['third_party_types'])) {
                $errors[] = 'Debe proporcionar al menos un tipo de tercero válido';
            }

            $identificationTypeId = null;
            if (! empty($validated['identification_type'])) {
                $identificationTypeId = $this->resolveCatalogCodesService->resolveIdentificationTypeId((string) $validated['identification_type']);
                if (! $identificationTypeId) {
                    $errors[] = "Tipo de identificación no encontrado: {$validated['identification_type']}";
                }
            }

            $hasIdentificationNumber = $validated['identification_number'] !== null;
            if ($hasIdentificationNumber && in_array($validated['identification_type'] ?? '', ['31', '13'], true)) {
                try {
                    DVValidator::validarDVOrFail(
                        $validated['identification_number'],
                        $validated['dv'] ?? null,
                        'Dígito de Verificación'
                    );
                } catch (Exception $e) {
                    $errors[] = $e->getMessage();
                }
            }

            $emailsForLinks = [];
            $emailsForValidation = [];
            foreach ($validated['emails'] ?? [] as $index => $emailRow) {
                if (! is_array($emailRow)) {
                    $errors[] = 'Cada correo debe ser un objeto con email_type y email.';

                    continue;
                }

                $emailValue = trim((string) ($emailRow['email'] ?? ''));
                $emailTypeCode = trim((string) ($emailRow['email_type'] ?? ''));
                $label = 'Correo #'.($index + 1);

                if ($emailValue !== '') {
                    $emailsForValidation[$label] = $emailValue;
                }

                if ($emailTypeCode === '') {
                    continue;
                }

                $emailTypeId = $this->resolveEmailTypeId($emailTypeCode);
                if ($emailTypeId === null) {
                    $errors[] = "Tipo de correo no encontrado: {$emailTypeCode}";

                    continue;
                }

                if ($emailValue === '') {
                    continue;
                }

                $emailsForLinks[] = [
                    'emailTypeId' => $emailTypeId,
                    'emailValue' => $emailValue,
                ];
            }

            try {
                EmailValidator::validateMultipleOrFail($emailsForValidation);
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }

            if ($emailsForLinks === [] && ! empty($validated['emails'])) {
                $errors[] = 'Debe proporcionar al menos un correo válido con su tipo.';
            }
            $issuanceCityId = null;
            $cityId = null;
            $regionId = null;
            $countryId = null;
            $legislationTypeId = null;
            $taxRegimeTypesId = [];
            $taxpayerTypeId = null;
            $vatResponsibility = null;

            if (! empty($validated['issuance_city'])) {
                $issuanceCityId = $this->resolveCatalogCodesService->resolveCityId((string) $validated['issuance_city']);
                if (! $issuanceCityId) {
                    $errors[] = "Ciudad de emisión no encontrada: {$validated['issuance_city']}";
                }
            }

            if (! empty($validated['city'])) {
                $cityId = $this->resolveCatalogCodesService->resolveCityId((string) $validated['city']);
                if (! $cityId) {
                    $errors[] = "Ciudad no encontrada: {$validated['city']}";
                }
            }

            if (! empty($validated['region'])) {
                $regionId = $this->resolveCatalogCodesService->resolveRegionId((string) $validated['region']);
                if (! $regionId) {
                    $errors[] = "Región/Departamento no encontrado: {$validated['region']}";
                }
            }

            if (! empty($validated['country'])) {
                $countryId = $this->resolveCatalogCodesService->resolveCountryId((string) $validated['country']);
                if (! $countryId) {
                    $errors[] = "País no encontrado: {$validated['country']}";
                }
            }

            if ($countryId !== null && ! $this->isColombia($validated['country'] ?? null, $countryId)) {
                $cityId = null;
                $regionId = null;
            }

            if (! empty($validated['legislation_type'])) {
                $legislationTypeId = $this->resolveCatalogCodesService->resolveLegislationTypeId((string) $validated['legislation_type']);
                if (! $legislationTypeId) {
                    $errors[] = "Tipo de legislación no encontrado: {$validated['legislation_type']}";
                }
            }

            $requestedTaxRegimeCodes = $validated['tax_regime_types'] ?? [];
            foreach ($requestedTaxRegimeCodes as $code) {
                $taxRegimeTypeId = $this->resolveCatalogCodesService->resolveTaxRegimeTypeId((string) $code);
                if (! $taxRegimeTypeId) {
                    $errors[] = "Tipo de régimen no encontrado: {$code}";
                } else {
                    $taxRegimeTypesId[] = $taxRegimeTypeId;
                }
            }

            $taxRegimeTypesId = array_values(array_unique($taxRegimeTypesId));
            if ($taxRegimeTypesId === [] && $requestedTaxRegimeCodes !== []) {
                $errors[] = 'Debe proporcionar al menos un tipo de régimen válido';
            }

            if ($taxRegimeTypesId !== []) {
                $comboError = $this->validateTaxRegimeCombinationService->execute($taxRegimeTypesId);
                if ($comboError !== null) {
                    $errors[] = $comboError;
                }
            }

            $rawVatResponsibility = $validated['vat_responsibility'] ?? null;
            if ($rawVatResponsibility !== null && $rawVatResponsibility !== '') {
                $vatResponsibility = strtoupper(trim((string) $rawVatResponsibility));
                if (! in_array($vatResponsibility, ['0', '1', '2'], true)) {
                    $errors[] = "Responsabilidad IVA no válida: {$vatResponsibility}";
                } else {
                    $validated['vat_responsibility'] = $vatResponsibility;
                }
            }

            // DOMA-183: la persona (PN o PJ) ya no se deduce del tipo de identificación
            // (puede haber PN con NIT). Llega en `taxpayer_type` o queda sin determinar.
            $taxpayerTypeCode = strtoupper(trim((string) ($validated['taxpayer_type'] ?? '')));
            if ($taxpayerTypeCode !== '') {
                $taxpayerTypeId = $this->resolveCatalogCodesService->resolveTaxpayerTypeIdByCode($taxpayerTypeCode);
                if (! $taxpayerTypeId) {
                    $errors[] = "Tipo de contribuyente no encontrado en el catálogo: {$taxpayerTypeCode}";
                }
            }
            unset($validated['taxpayer_type']);

            if (count($errors) === $errorsCountBefore) {
                $prepared = $this->buildPreparedData($validated, [
                    'third_party_types' => $thirdPartyTypesId,
                    'identification_type_id' => $identificationTypeId,
                    'city_id' => $cityId,
                    'issuance_city_id' => $issuanceCityId,
                    'country_id' => $countryId,
                    'region_id' => $regionId,
                    'legislation_type_id' => $legislationTypeId,
                    'tax_regime_type_id' => $taxRegimeTypesId,
                    'vat_responsibility' => $vatResponsibility,
                    'taxpayer_type_id' => $taxpayerTypeId,
                    'emails' => $emailsForLinks,
                ]);
            }
        }

        $number = $identificationNumber !== '' ? $identificationNumber : null;

        if ($errors !== []) {
            return new PrepareThirdPartyFromCatalogResult(false, $errors, null, $number);
        }

        if ($prepared === null) {
            return new PrepareThirdPartyFromCatalogResult(false, ['No se pudo preparar el tercero para creación.'], null, $number);
        }

        return new PrepareThirdPartyFromCatalogResult(true, [], $prepared, $number);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $resolved
     * @return array<string, mixed>
     */
    private function buildPreparedData(array $validated, array $resolved): array
    {
        $data = array_merge([
            'dv' => null,
            'first_name' => null,
            'other_names' => null,
            'first_last_name' => null,
            'second_last_name' => null,
            'full_name' => null,
            'company_name' => null,
            'search_name' => null,
            'phone_code' => '',
            'contact_phone_code' => null,
            'contact_phone_number' => null,
            'status' => '1',
        ], $validated, $resolved);

        // full_name y search_name nunca se reciben: siempre se calculan.
        $fullName = trim(implode(' ', $this->nameParts($data)));
        $data['full_name'] = $fullName;
        $data['search_name'] = ! empty($data['identification_number']) && $fullName !== ''
            ? $data['identification_number'].' - '.$fullName
            : trim(($data['identification_number'] ?? '').' '.$fullName);

        $data['status'] = $data['status'] ?? '1';

        return $data;
    }

    /**
     * Partes del nombre: nombres y apellidos, y razón social.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function nameParts(array $data): array
    {
        $parts = array_values(array_filter([
            $data['first_name'] ?? null,
            $data['other_names'] ?? null,
            $data['first_last_name'] ?? null,
            $data['second_last_name'] ?? null,
            $data['company_name'] ?? null,
        ]));

        return $parts;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function normalizeCatalogInput(array $input): array
    {
        if (empty($input['region']) && ! empty($input['region_id'])) {
            $input['region'] = $input['region_id'];
        }

        if (empty($input['city']) && ! empty($input['city_id'])) {
            $input['city'] = $input['city_id'];
        }

        foreach (['other_names', 'second_last_name', 'phone_code', 'contact_phone_code'] as $field) {
            if (array_key_exists($field, $input) && $input[$field] === '') {
                $input[$field] = null;
            }
        }

        return $input;
    }

    private function isColombia(?string $countryInput, ?int $countryId): bool
    {
        if ($countryInput !== null && $countryInput !== '') {
            $normalized = strtoupper(trim($countryInput));
            if ($normalized === '169' || $normalized === 'COLOMBIA') return true;
        }

        $colombiaId = $this->resolveCatalogCodesService->resolveCountryId('169');

        return $countryId !== null && $colombiaId !== null && $countryId === $colombiaId;
    }

    /** @return array{status: string, search_name: string}|null */
    private function existing(string $identificationNumber): ?array
    {
        if (! array_key_exists($identificationNumber, $this->existingByNumber)) {
            $this->existingByNumber[$identificationNumber] = $this->thirdPartyRepository
                ->findStatusesByIdentificationNumbers([$identificationNumber])[$identificationNumber] ?? null;
        }

        return $this->existingByNumber[$identificationNumber];
    }

    private function resolveEmailTypeId(string $codeOrDescription): ?int
    {
        if (! array_key_exists($codeOrDescription, $this->emailTypeIds)) {
            $this->emailTypeIds[$codeOrDescription] = $this->findEmailTypeId($codeOrDescription);
        }

        return $this->emailTypeIds[$codeOrDescription];
    }

    private function findEmailTypeId(string $codeOrDescription): ?int
    {
        return $this->catalogs->emailTypeIdByCodeOrDescription($codeOrDescription);
    }
}
