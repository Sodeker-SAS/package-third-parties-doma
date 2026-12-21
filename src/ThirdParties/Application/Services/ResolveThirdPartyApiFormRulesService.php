<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\Support\Validators\IdentificationNumberFormatter;
use Closure;

/**
 * Reglas de validación del tercero para la API por códigos de catálogo
 * (POST third-parties/store y third-parties/store/validate). Equivalente por
 * código de ResolveThirdPartyWebFormRulesService: el tercero llega en snake_case
 * y los catálogos se envían por código, no por id. Se aplican sobre el tercero
 * mismo (sin prefijo) en ValidateThirdPartyFromCatalogService.
 *
 * Dos niveles de reglas:
 *
 *  1. Configurables — los campos que el catálogo de formularios exige para los
 *     tipos de tercero enviados (por código), combinados por unión: lo base de
 *     cada formulario más lo que Sódeker marcó como obligatorio en cada tipo.
 *  2. Derivadas y NO configurables — dependen de otro dato ya diligenciado:
 *     - Con tipo de identificación: número siempre, con letras solo en los tipos
 *       alfanuméricos (pasaporte, documento extranjero, NIT de otro país); DV y razón social si es NIT;
 *       nombres y apellidos si no lo es; lugar de expedición salvo NIT,
 *       Pasaporte y Documento de identificación de extranjero.
 *     - Sin tipo de identificación: razón social, o primer nombre y primer apellido.
 *   full_name y search_name nunca se reciben: se calculan con los nombres o la razón social.
 *     - Con país Colombia (código 169): departamento y ciudad.
 *
 * Que cada código exista en su catálogo lo valida PrepareThirdPartyFromCatalogService.
 */
final class ResolveThirdPartyApiFormRulesService
{
    /** Campo del payload => código del campo en el catálogo de formularios. */
    public const REQUIRABLE_FIELDS = [
        'identification_type' => 'identificationTypeId',
        'country' => 'countryId',
        'legislation_type' => 'legislationTypeId',
        'vat_responsibility' => 'vatResponsibility',
        'address' => 'address',
        'phone_number' => 'phoneNumber',
        'emails' => 'emails',
        'tax_regime_types' => 'taxRegimeTypeId',
    ];

    private const IDENTIFICATION_CODE_NIT = '31';
    private const IDENTIFICATION_CODES_WITHOUT_ISSUANCE_CITY = [self::IDENTIFICATION_CODE_NIT, '41', '42'];
    private const COLOMBIA_COUNTRY_CODE = '169';

    public function __construct(
        private readonly ResolveThirdPartyFormsContract $resolveThirdPartyForms,
    ) {}

    /**
     * @param  bool  $import  importación: el tercero puede llegar sin tipos (con tipos,
     *                        igual exige los obligatorios de sus formularios) y trae su
     *                        estado del archivo (`status` 1 activo, 0 inactivo)
     */
    public function execute(array $thirdParty, bool $import = false): array
    {
        $input = is_array($thirdParty) ? $thirdParty : [];
        $requirements = $this->resolveRequirements($input['third_party_types'] ?? []);
        $identificationType = $this->toCode($input['identification_type'] ?? null);
        $hasIdentificationType = $identificationType !== null;

        $rules = [
            'third_party_types' => $import ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'third_party_types.*' => ['required'],
            'identification_type' => [$this->presence($requirements['identification_type']), 'string'],
            'identification_number' => [$this->presence($hasIdentificationType), 'string', 'max:20'],
            'dv' => ['nullable', 'string', 'max:1'],
            'issuance_city' => ['nullable', 'string'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'other_names' => ['nullable', 'string', 'max:255'],
            'first_last_name' => ['nullable', 'string', 'max:255'],
            'second_last_name' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'country' => [$this->presence($requirements['country']), 'string'],
            'region' => ['nullable', 'string'],
            'region_id' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'city_id' => ['nullable', 'string'],
            'legislation_type' => [$this->presence($requirements['legislation_type']), 'string'],
            'tax_regime_types' => [$this->presence($requirements['tax_regime_types']), 'array'],
            'tax_regime_types.*' => ['string'],
            // DOMA-183: PN o PJ; sin él la persona queda sin determinar.
            'taxpayer_type' => ['nullable', 'string', 'in:PN,PJ,pn,pj'],
            'vat_responsibility' => [$this->presence($requirements['vat_responsibility']), 'in:0,1,2'],
            'address' => [$this->presence($requirements['address']), 'string', 'max:255'],
            'phone_code' => ['nullable', 'string', 'max:10'],
            'phone_number' => [$this->presence($requirements['phone_number']), 'string', 'max:20'],
            'contact_phone_code' => ['nullable', 'string', 'max:10'],
            'contact_phone_number' => ['nullable', 'string', 'max:20'],
            'emails' => [$this->presence($requirements['emails']), 'array'],
            'emails.*.email_type' => ['required', 'string'],
            'emails.*.email' => ['required', 'email', 'max:254'],
        ];

        if ($import) {
            $rules['status'] = ['nullable', 'in:0,1'];
        }

        if ($requirements['tax_regime_types']) {
            $rules['tax_regime_types'][] = 'min:1';
        }
        if ($requirements['emails']) {
            $rules['emails'][] = 'min:1';
        }

        // Sin tipo de identificación el nombre sale de la razón social o de nombre
        // y apellido: con alguno de los dos basta.
        if (! $hasIdentificationType) {
            $rules['company_name'] = ['required_without_all:first_name,first_last_name', 'nullable', 'string', 'max:255'];
            $rules['first_name'] = ['required_with:first_last_name', 'nullable', 'string', 'max:255'];
            $rules['first_last_name'] = ['required_with:first_name', 'nullable', 'string', 'max:255'];
        }

        // Cascade del tipo de identificación (llega como código DIAN).
        if ($hasIdentificationType) {
            if ($identificationType === self::IDENTIFICATION_CODE_NIT) {
                $rules['dv'] = ['required', 'string', 'max:1'];
                $rules['company_name'] = ['required', 'string', 'max:255'];
            } else {
                // Todo tipo que no sea NIT es persona natural (también PEP y PPT).
                $rules['first_name'] = ['required', 'string', 'max:255'];
                $rules['first_last_name'] = ['required', 'string', 'max:255'];
            }

            // Sin esto el formateador quitaría las letras de un tipo numérico y el
            // número terminaría siendo otro ("10A07B" → "1007").
            $rules['identification_number'][] = static function (string $attribute, mixed $value, Closure $fail) use ($identificationType): void {
                if (is_scalar($value) && ! IdentificationNumberFormatter::hasValidCharacters((string) $value, $identificationType)) {
                    $fail('El número de identificación solo admite dígitos para este tipo de identificación; las letras solo se aceptan en pasaporte, documento de identificación extranjero y NIT de otro país.');
                }
            };

            if (! in_array($identificationType, self::IDENTIFICATION_CODES_WITHOUT_ISSUANCE_CITY, true)) {
                $rules['issuance_city'] = ['required', 'string'];
            }
        }

        // Cascade del país: Colombia exige departamento y ciudad (por código o por *_id).
        if ($this->isColombia($input['country'] ?? null)) {
            $rules['region'] = ['required_without:region_id', 'nullable', 'string'];
            $rules['city'] = ['required_without:city_id', 'nullable', 'string'];
        }

        return $rules;
    }

    /**
     * Obligatoriedad de los campos configurables para los códigos de tipo enviados.
     * @param  mixed  $typeCodes
     * @return array<string, bool>
     */
    public function resolveRequirements($typeCodes): array
    {
        $resolved = $this->resolveThirdPartyForms->forTypeCodes(is_array($typeCodes) ? array_values($typeCodes) : [$typeCodes]);

        $requirements = [];
        foreach (self::REQUIRABLE_FIELDS as $field => $catalogField) {
            $requirements[$field] = $resolved->requires($catalogField);
        }

        return $requirements;
    }

    public function messages(): array
    {
        return [
            'third_party_types.required' => 'Debe enviar al menos un tipo de tercero.',
            'third_party_types.min' => 'Debe enviar al menos un tipo de tercero.',
            'identification_number.required' => 'El número de identificación es obligatorio cuando se envía el tipo de identificación.',
            'company_name.required_without_all' => 'Sin tipo de identificación debe enviar la razón social, o el primer nombre y el primer apellido.',
            'first_name.required_with' => 'El primer nombre es obligatorio cuando se envía el primer apellido.',
            'first_last_name.required_with' => 'El primer apellido es obligatorio cuando se envía el primer nombre.',
            'first_name.required' => 'El primer nombre es obligatorio para personas naturales.',
            'first_last_name.required' => 'El primer apellido es obligatorio para personas naturales.',
            'company_name.required' => 'La razón social es obligatoria para NIT (tipo 31).',
            'dv.required' => 'El dígito de verificación es obligatorio para NIT (tipo 31).',
            'issuance_city.required' => 'La ciudad de expedición es obligatoria para este tipo de identificación.',
            'region.required_without' => 'El departamento/región es obligatorio cuando el país es Colombia (169).',
            'city.required_without' => 'La ciudad es obligatoria cuando el país es Colombia (169).',
            'vat_responsibility.in' => 'La responsabilidad IVA debe ser 0, 1 o 2.',
            'taxpayer_type.in' => 'El tipo de persona debe ser PN (persona natural) o PJ (persona jurídica).',
            'emails.required' => 'Debe asignar al menos un correo con su tipo.',
            'emails.min' => 'Debe asignar al menos un correo con su tipo.',
            'emails.*.email_type.required' => 'Cada correo debe tener un tipo.',
            'emails.*.email.required' => 'El correo no puede quedar vacío.',
            'emails.*.email.email' => 'El correo no tiene un formato válido.',
        ];
    }

    /** Nombres en español de los campos, para los mensajes por defecto del validador. */
    public function attributes(): array
    {
        return [
            'third_party_types' => 'tipos de tercero',
            'identification_type' => 'tipo de identificación',
            'identification_number' => 'número de identificación',
            'dv' => 'dígito de verificación',
            'issuance_city' => 'ciudad de expedición',
            'first_name' => 'primer nombre',
            'other_names' => 'otros nombres',
            'first_last_name' => 'primer apellido',
            'second_last_name' => 'segundo apellido',
            'company_name' => 'razón social',
            'country' => 'país',
            'region' => 'departamento/región',
            'city' => 'ciudad',
            'legislation_type' => 'tipo de legislación',
            'tax_regime_types' => 'regímenes tributarios',
            'tax_regime_types.*' => 'régimen tributario',
            'vat_responsibility' => 'responsabilidad IVA',
            'taxpayer_type' => 'tipo de persona',
            'address' => 'dirección',
            'phone_code' => 'código telefónico',
            'phone_number' => 'teléfono',
            'contact_phone_code' => 'código telefónico de contacto',
            'contact_phone_number' => 'teléfono de contacto',
            'emails' => 'correos',
            'emails.*.email_type' => 'tipo de correo',
            'emails.*.email' => 'correo',
        ];
    }

    private function presence(bool $isRequired): string
    {
        return $isRequired ? 'required' : 'nullable';
    }

    /** @param  mixed  $countryInput */
    private function isColombia($countryInput): bool
    {
        $country = $this->toCode($countryInput);
        if ($country === null) return false;

        // Solo por código, como siempre lo hizo la API (`required_if:country,169`):
        // exigirlo también con el nombre rompería a quien manda "Colombia" sin
        // departamento ni ciudad.
        return $country === self::COLOMBIA_COUNTRY_CODE;
    }

    /** @param  mixed  $value */
    private function toCode($value): ?string
    {
        if (! is_scalar($value)) return null;
        $code = trim((string) $value);

        return $code === '' ? null : $code;
    }
}
