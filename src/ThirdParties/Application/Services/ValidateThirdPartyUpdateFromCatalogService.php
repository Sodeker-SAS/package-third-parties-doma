<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Services\PrepareThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ResolveThirdPartyCatalogCodesService;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyUpdateChanges;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyUpdateValidation;
use Illuminate\Support\Facades\Validator;

/**
 * Valida la actualización de UN tercero existente recibida por la API con
 * catálogos por código, y calcula qué cambia.
 *
 * Solo se toman los campos actualizables que llegan con valor: lo que no viene
 * (o viene vacío) se conserva. Nunca se tocan la identificación, el DV, el estado
 * ni el tipo de contribuyente; nombre completo y nombre de búsqueda se recalculan
 * al guardar.
 *
 * Una actualización no puede dejar al tercero peor de lo que estaba, pero tampoco
 * se bloquea por lo que el tercero ya incumplía:
 *  1. Las reglas de ResolveThirdPartyApiFormRulesService (las mismas de la
 *     creación) se aplican al tercero con la actualización ya hecha, y solo
 *     cuentan los errores que el tercero guardado no tenía. Así se exige, por
 *     ejemplo, lo que pide un tipo de tercero nuevo.
 *  2. Los códigos de catálogo de los campos enviados se resuelven con
 *     PrepareThirdPartyFromCatalogService, como al crear.
 */
class ValidateThirdPartyUpdateFromCatalogService
{
    /** Campo actualizable del cuerpo => campos resueltos que puede cambiar. */
    public const UPDATABLE_FIELDS = [
        'first_name' => ['first_name'],
        'other_names' => ['other_names'],
        'first_last_name' => ['first_last_name'],
        'second_last_name' => ['second_last_name'],
        'company_name' => ['company_name'],
        'address' => ['address'],
        'phone_code' => ['phone_code'],
        'phone_number' => ['phone_number'],
        'contact_phone_code' => ['contact_phone_code'],
        'contact_phone_number' => ['contact_phone_number'],
        'vat_responsibility' => ['vat_responsibility'],
        'country' => ['country_id'],
        'region' => ['region_id'],
        'city' => ['city_id'],
        'issuance_city' => ['issuance_city_id'],
        'legislation_type' => ['legislation_type_id'],
        'tax_regime_types' => ['tax_regime_type_id'],
        'third_party_types' => ['third_party_types'],
        'emails' => ['emails'],
    ];

    /** Nombres alternos que acepta la API para un campo. */
    private const ALIASES = [
        'region_id' => 'region',
        'city_id' => 'city',
    ];

    public function __construct(
        private readonly ResolveThirdPartyApiFormRulesService $rules,
        private readonly PrepareThirdPartyFromCatalogService $prepare,
        private readonly ResolveThirdPartyCatalogCodesService $catalogCodes,
    ) {}

    /**
     * @param  array<string, mixed>  $input  tercero en snake_case, catálogos por código
     */
    public function execute(ThirdPartyCatalogSnapshot $current, array $input): ThirdPartyUpdateValidation
    {
        $sent = $this->sentFields(ValidateThirdPartyFromCatalogService::numbersAsText($input));
        if ($sent === []) {
            return new ThirdPartyUpdateValidation(desired: $current->resolved, current: $current);
        }

        $merged = $this->merge($current->catalog, $sent);
        [$errors, $invalidFields] = $this->newRuleErrors($current->catalog, $merged);

        // Solo se resuelven en catálogo los campos que pasaron sus reglas, para
        // no repetir el error de un mismo campo.
        $toResolve = array_diff_key($sent, $invalidFields);
        $prepared = [];
        if ($toResolve !== []) {
            // Los tipos que ya tiene el tercero se conservan aunque estén inactivos.
            $result = $this->prepare->execute(
                $this->withCountryContext($toResolve, $merged),
                array_map('strval', (array) ($current->catalog['third_party_types'] ?? [])),
            );
            $errors = [...$errors, ...$result->errors];
            $prepared = $result->prepared ?? [];
        }

        if ($errors !== []) {
            return new ThirdPartyUpdateValidation(errors: $errors);
        }

        $fields = [];
        $desired = $current->resolved;
        foreach (array_keys($sent) as $field) {
            foreach (self::UPDATABLE_FIELDS[$field] as $resolvedField) {
                $fields[$resolvedField] = $resolvedField;
                $desired[$resolvedField] = $prepared[$resolvedField] ?? null;
            }
        }

        // Fuera de Colombia no hay departamento ni ciudad: cambiar de país los quita.
        if (isset($sent['country']) && ! $this->isColombia((string) $sent['country'], $prepared['country_id'] ?? null)) {
            foreach (['region_id', 'city_id'] as $resolvedField) {
                $fields[$resolvedField] = $resolvedField;
                $desired[$resolvedField] = null;
            }
        }

        $changes = ThirdPartyUpdateChanges::between($current->resolved, $desired, array_values($fields));

        // Lo deseado es el tercero guardado con los cambios: los campos que no
        // cambian conservan su valor tal como está guardado.
        $desired = $current->resolved;
        foreach ($changes as $field => $change) {
            $desired[$field] = $change['new'];
        }

        return new ThirdPartyUpdateValidation(changes: $changes, desired: $desired, current: $current);
    }

    /**
     * Los campos actualizables que llegaron con valor.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function sentFields(array $input): array
    {
        foreach (self::ALIASES as $alias => $field) {
            if (! self::isPresent($input[$field] ?? null) && self::isPresent($input[$alias] ?? null)) {
                $input[$field] = $input[$alias];
            }
        }

        $sent = [];
        foreach (array_keys(self::UPDATABLE_FIELDS) as $field) {
            if (self::isPresent($input[$field] ?? null)) {
                $sent[$field] = $input[$field];
            }
        }

        return $sent;
    }

    /**
     * El tercero guardado con lo enviado encima. Tipos de tercero y correos se
     * suman a los que ya tiene; el resto se reemplaza.
     *
     * @param  array<string, mixed>  $catalog
     * @param  array<string, mixed>  $sent
     * @return array<string, mixed>
     */
    private function merge(array $catalog, array $sent): array
    {
        foreach ($sent as $field => $value) {
            $catalog[$field] = match ($field) {
                'third_party_types' => $this->unionCodes($catalog['third_party_types'] ?? [], $value),
                'emails' => is_array($value) ? [...array_values($catalog['emails'] ?? []), ...array_values($value)] : $value,
                default => $value,
            };
        }

        return $catalog;
    }

    /**
     * @param  list<string>  $current
     * @return list<mixed>|mixed
     */
    private function unionCodes(array $current, mixed $sent): mixed
    {
        if (! is_array($sent)) {
            return $sent;
        }

        $known = array_map(static fn (string $code): string => strtoupper(trim($code)), $current);
        $union = $current;
        foreach ($sent as $code) {
            if (! is_scalar($code) || ! in_array(strtoupper(trim((string) $code)), $known, true)) {
                $union[] = $code;
            }
        }

        return $union;
    }

    /**
     * Errores de las reglas que trae la actualización: los del tercero
     * actualizado que el tercero guardado no tenía.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $merged
     * @return array{0: list<string>, 1: array<string, true>} [errores, campos con error]
     */
    private function newRuleErrors(array $current, array $merged): array
    {
        $currentErrors = $this->ruleErrors($current);

        $errors = [];
        $invalidFields = [];
        foreach ($this->ruleErrors($merged) as $key => $messages) {
            $new = array_values(array_diff($messages, $currentErrors[$key] ?? []));
            if ($new === []) {
                continue;
            }

            array_push($errors, ...$new);
            $invalidFields[explode('.', (string) $key)[0]] = true;
        }

        return [$errors, $invalidFields];
    }

    /**
     * @param  array<string, mixed>  $thirdParty
     * @return array<string, list<string>> campo => mensajes
     */
    private function ruleErrors(array $thirdParty): array
    {
        return Validator::make(
            $thirdParty,
            $this->rules->execute($thirdParty),
            $this->rules->messages(),
            $this->rules->attributes(),
        )->errors()->messages();
    }

    /**
     * Departamento y ciudad dependen del país: si se envían sin país, se
     * resuelven con el del tercero.
     *
     * @param  array<string, mixed>  $toResolve
     * @param  array<string, mixed>  $merged
     * @return array<string, mixed>
     */
    private function withCountryContext(array $toResolve, array $merged): array
    {
        $needsCountry = isset($toResolve['region']) || isset($toResolve['city']);
        if ($needsCountry && ! isset($toResolve['country']) && self::isPresent($merged['country'] ?? null)) {
            $toResolve['country'] = $merged['country'];
        }

        return $toResolve;
    }

    /** Mismo criterio de PrepareThirdPartyFromCatalogService: por código, nombre o id. */
    private function isColombia(string $country, mixed $countryId): bool
    {
        if (in_array(strtoupper(trim($country)), ['169', 'COLOMBIA'], true)) {
            return true;
        }

        $colombiaId = $this->catalogCodes->resolveCountryId('169');

        return $colombiaId !== null && is_numeric($countryId) && (int) $countryId === $colombiaId;
    }

    private static function isPresent(mixed $value): bool
    {
        return is_array($value) ? $value !== [] : (is_scalar($value) && trim((string) $value) !== '');
    }
}
