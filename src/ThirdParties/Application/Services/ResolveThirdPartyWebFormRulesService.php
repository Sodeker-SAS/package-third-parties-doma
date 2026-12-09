<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/**
 * Reglas de validación del tercero para el FLUJO WEB (módulos ThirdParties y
 * Empresa). Espejo en servidor de resources/js/Composables/useThirdPartyFormValidation.js
 * y useThirdPartyTypeRequirements.js: si el frontend queda desactualizado o
 * alguien arma la petición a mano, el backend exige lo mismo.
 *
 * La API de creación desde catálogo (POST third-parties/store) aplica las
 * mismas reglas con códigos en ResolveThirdPartyApiFormRulesService; ambas
 * resuelven la obligatoriedad configurable en el catálogo de formularios (ResolveThirdPartyFormsContract).
 *
 * Dos niveles de reglas:
 *
 *  1. Configurables — los campos que los formularios de los tipos de tercero
 *     seleccionados marcan como obligatorios, combinados por unión (OR): si
 *     cualquiera de los tipos exige el campo, el campo es obligatorio.
 *  2. Derivadas y NO configurables — dependen de otro dato ya diligenciado:
 *     - Con tipo de identificación: número siempre; DV y razón social si es NIT;
 *       nombres y apellidos si no lo es; lugar de expedición salvo NIT,
 *       Pasaporte y Documento de identificación de extranjero.
 *     - Sin tipo de identificación: nombre libre (alimenta full_name y search_name).
 *     - Con país Colombia: departamento y ciudad.
 */
final class ResolveThirdPartyWebFormRulesService
{
    /**
     * Campos raíz cuya obligatoriedad configura el catálogo de formularios
     * (base de cada formulario + lo que exige cada tipo tercero de la empresa).
     */
    public const REQUIRABLE_FIELDS = [
        'identificationTypeId', 'countryId', 'legislationTypeId', 'vatResponsibility',
        'address', 'phoneNumber', 'emails', 'taxRegimeTypeId',
    ];

    /**
     * Código DIAN del NIT (persona jurídica: DV + razón social). Se resuelve por
     * código y no por id porque los ids del catálogo cambian entre tenants.
     */
    private const IDENTIFICATION_CODE_NIT = '31';

    /**
     * Códigos DIAN que NO exigen lugar de expedición:
     * 31 = NIT, 41 = Pasaporte, 42 = Documento de identificación de extranjero.
     */
    private const IDENTIFICATION_CODES_WITHOUT_ISSUANCE_CITY = [self::IDENTIFICATION_CODE_NIT, '41', '42'];

    /**
     * Códigos cuyo número de identificación admite letras: 41 = Pasaporte,
     * 42 = Documento de identificación de extranjero. El resto son numéricos
     * (el DV de NIT y cédula se calcula sobre un número puro).
     */
    private const IDENTIFICATION_CODES_WITH_ALPHANUMERIC_NUMBER = ['41', '42'];

    /** Longitud máxima: igual a shd_third_parties.identification_number. */
    private const IDENTIFICATION_NUMBER_MAX_LENGTH = 20;

    /** Código DIAN de Colombia (ver CountrySeeder). */
    private const COLOMBIA_COUNTRY_CODE = '169';

    public function __construct(
        private ResolveThirdPartyFormsContract $resolveThirdPartyForms,
        private SharedCatalogRepositoryInterface $catalogs,
    ) {}

    /**
     * @param  array<string, mixed>  $input  payload del formulario web
     * @return array<string, array<int, string>> reglas para el FormRequest
     */
    public function execute(array $input): array
    {
        $requirements = $this->resolveRequirements($input['thirdPartyTypesId'] ?? []);

        $identificationTypeId = $this->toPositiveInt($input['identificationTypeId'] ?? null);
        $hasIdentificationType = $identificationTypeId !== null;

        $rules = [
            // Tipos Tercero: sin tipos es un tercero base, de uso genérico. Solo lo
            // permite el módulo Terceros de Suite (`allow_without_type`); en los demás
            // módulos el tercero lleva al menos un tipo.
            'thirdPartyTypesId' => $this->allowsWithoutType() ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'thirdPartyTypesId.*' => ['integer', 'min:1'],

            'identificationTypeId' => [$this->presence($requirements['identificationTypeId']), 'int'],
            'countryId' => [$this->presence($requirements['countryId']), 'int'],
            'regionId' => ['nullable', 'int'],
            'cityId' => ['nullable', 'int'],
            'issuanceCityId' => ['nullable', 'int'],
            'taxpayerTypeId' => ['nullable', 'int'],
            'vatResponsibility' => [$this->presence($requirements['vatResponsibility']), 'string'],
            'legislationTypeId' => [$this->presence($requirements['legislationTypeId']), 'int'],

            'identificationNumber' => [
                $this->presence($hasIdentificationType),
                'string',
                'max:'.self::IDENTIFICATION_NUMBER_MAX_LENGTH,
            ],
            'dv' => ['nullable', 'string'],
            'firstName' => ['nullable', 'string'],
            'otherName' => ['nullable', 'string'],
            'firstLastName' => ['nullable', 'string'],
            'secondLastName' => ['nullable', 'string'],
            'companyName' => ['nullable', 'string'],
            // Sin tipo de identificación el nombre libre es la única fuente de full_name.
            'fullName' => [$this->presence(! $hasIdentificationType), 'string', 'max:255'],

            'address' => [$this->presence($requirements['address']), 'string', 'max:255'],
            // Payload del componente de dirección (se guarda en shd_addresses).
            'addressData' => ['nullable', 'array'],
            'addressData.address_mode' => ['nullable', 'in:simple,structured'],
            'addressData.city_id' => ['nullable', 'integer'],
            'addressData.type_of_street' => ['nullable', 'string', 'max:100'],
            'addressData.street' => ['nullable', 'string', 'max:100'],
            'addressData.has_number' => ['nullable', 'in:0,1'],
            'addressData.number_1' => ['nullable', 'string', 'max:10'],
            'addressData.number_2' => ['nullable', 'string', 'max:10'],
            'addressData.additional_information' => ['nullable', 'string', 'max:100'],
            'addressData.full_address' => ['nullable', 'string', 'max:255'],
            'addressData.latitude' => ['nullable', 'numeric'],
            'addressData.longitude' => ['nullable', 'numeric'],
            'phoneCode' => [$this->presence($requirements['phoneNumber']), 'string'],
            'phoneNumber' => [$this->presence($requirements['phoneNumber']), 'string'],
            'contactPhoneCode' => ['nullable', 'string'],
            'contactPhoneNumber' => ['nullable', 'string'],
            'status' => ['required', 'string'],

            'taxRegimeTypeId' => [$this->presence($requirements['taxRegimeTypeId']), 'array'],
            'emails' => [$this->presence($requirements['emails']), 'array'],
            // Las filas enviadas deben estar completas, obligatoria la card o no.
            'emails.*.emailTypeId' => ['required', 'integer'],
            'emails.*.emailValue' => ['required', 'string', 'email', 'max:254'],
            'emails.*.emailId' => ['nullable', 'integer'],
            'emails.*.isNew' => ['nullable', 'boolean'],
        ] + self::taxProfileRules();

        if ($requirements['taxRegimeTypeId']) {
            $rules['taxRegimeTypeId'][] = 'min:1';
        }
        if ($requirements['emails']) {
            $rules['emails'][] = 'min:1';
        }

        // Cascade del tipo de identificación (resuelto por código DIAN).
        if ($hasIdentificationType) {
            $code = $this->identificationTypeCode($identificationTypeId);

            if ($code === self::IDENTIFICATION_CODE_NIT) {
                $rules['dv'] = ['required', 'string'];
                $rules['companyName'] = ['required', 'string'];
            } else {
                $rules['firstName'] = ['required', 'string'];
                $rules['firstLastName'] = ['required', 'string'];
            }

            if ($code !== null && ! in_array($code, self::IDENTIFICATION_CODES_WITHOUT_ISSUANCE_CITY, true)) {
                $rules['issuanceCityId'] = ['required', 'int'];
            }

            // Formato del número: alfanumérico sin espacios solo en pasaporte y
            // documento de extranjero; el resto, dígitos.
            $rules['identificationNumber'][] = in_array($code, self::IDENTIFICATION_CODES_WITH_ALPHANUMERIC_NUMBER, true)
                ? 'regex:/^[0-9A-Za-z]+$/'
                : 'regex:/^[0-9]+$/';
        }

        // Cascade del país: Colombia exige departamento y ciudad.
        if ($this->isColombia($input['countryId'] ?? null)) {
            $rules['regionId'] = ['required', 'int'];
            $rules['cityId'] = ['required', 'int'];
        }

        return $rules;
    }

    /**
     * Obligatoriedad de los campos configurables para los tipos seleccionados.
     *
     * @param  mixed  $selectedTypeIds
     * @return array<string, bool>
     */
    public function resolveRequirements($selectedTypeIds): array
    {
        $selected = [];
        foreach ((array) $selectedTypeIds as $id) {
            $typeId = $this->toPositiveInt($id);
            if ($typeId !== null) {
                $selected[] = $typeId;
            }
        }

        // Sin tipos es un tercero base: solo cuentan los obligatorios base del formulario core.
        $resolved = $this->resolveThirdPartyForms->forTypes($selected);

        $requirements = [];
        foreach (self::REQUIRABLE_FIELDS as $field) {
            $requirements[$field] = $resolved->requires($field);
        }

        return $requirements;
    }

    /**
     * Bloque `taxProfile` del formulario (Información RUT). El bloque avanzado va
     * por su propia ruta, con la acción `advancedTaxProfile`.
     *
     * @return array<string, list<string>>
     */
    public static function taxProfileRules(): array
    {
        return [
            'taxProfile' => ['nullable', 'array'],
            'taxProfile.effectiveDate' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'taxProfile.rutFormNumber' => ['nullable', 'string', 'max:30'],
            'taxProfile.rutFormConcept' => ['nullable', 'in:registration,update'],
            'taxProfile.rutDocumentDate' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.rutGeneratedAt' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.responsibilities' => ['nullable', 'array'],
            'taxProfile.responsibilities.*.uuid' => ['nullable', 'string', 'size:26'],
            'taxProfile.responsibilities.*.taxRegimeTypeId' => ['required', 'integer', 'min:1'],
            'taxProfile.responsibilities.*.validFrom' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.responsibilities.*.validTo' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.responsibilities.*.source' => ['nullable', 'in:rut,manual'],
            'taxProfile.responsibilities.*.observations' => ['nullable', 'string', 'max:500'],
            'taxProfile.activities' => ['nullable', 'array'],
            'taxProfile.activities.*.uuid' => ['nullable', 'string', 'size:26'],
            'taxProfile.activities.*.ciiuCode' => ['nullable', 'string', 'max:4'],
            'taxProfile.activities.*.activityType' => ['nullable', 'in:main,secondary,other'],
            'taxProfile.activities.*.startDate' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.activities.*.endDate' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    private function allowsWithoutType(): bool
    {
        return (bool) config('doma-third-parties.allow_without_type', false);
    }

    private function presence(bool $isRequired): string
    {
        return $isRequired ? 'required' : 'nullable';
    }

    /** Código DIAN del tipo de identificación, o null si no está en el catálogo. */
    public function identificationTypeCode(int $identificationTypeId): ?string
    {
        $code = trim((string) ($this->catalogs->identificationTypeCodes()[$identificationTypeId] ?? ''));

        return $code === '' ? null : $code;
    }

    /** @param  mixed  $countryId */
    private function isColombia($countryId): bool
    {
        $id = $this->toPositiveInt($countryId);
        if ($id === null) {
            return false;
        }

        // ListCountriesService devuelve ['data' => CountryDTO[]], no arreglos.
        return $this->catalogs->countryIdByCode(self::COLOMBIA_COUNTRY_CODE) === $id;
    }

    /** @param  mixed  $value */
    private function toPositiveInt($value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }
        $int = (int) $value;

        return $int > 0 ? $int : null;
    }
}
