<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

/**
 * Qué puede cambiar un módulo extensión (p. ej. Colaboradores) de un tercero
 * compartido: uno sin tipos o con tipos de otros módulos.
 *
 * Los campos van en grupos que se bloquean juntos (el teléfono con su
 * indicativo, la dirección con su detalle, los datos RUT). Un grupo con algún
 * dato es de otros módulos: se ve informativo y solo lo cambia quien tiene el
 * permiso de editar. Un grupo vacío se completa. La pantalla y el servidor usan
 * los mismos grupos.
 *
 * Las claves son las del formulario: `campo` en la raíz y `taxProfile.campo`
 * dentro del perfil tributario.
 */
final class ThirdPartySharedFieldsPolicy
{
    /** @var array<string, list<string>> */
    public const GROUPS = [
        'identificationTypeId' => ['identificationTypeId'],
        'identificationNumber' => ['identificationNumber', 'dv'],
        'issuanceCityId' => ['issuanceCityId'],
        'firstName' => ['firstName'],
        'otherName' => ['otherName'],
        'firstLastName' => ['firstLastName'],
        'secondLastName' => ['secondLastName'],
        'companyName' => ['companyName'],
        'fullName' => ['fullName'],
        'status' => ['status'],
        'countryId' => ['countryId'],
        'regionId' => ['regionId'],
        'cityId' => ['cityId'],
        'address' => ['address', 'addressData'],
        'phoneNumber' => ['phoneCode', 'phoneNumber'],
        'contactPhoneNumber' => ['contactPhoneCode', 'contactPhoneNumber'],
        'emails' => ['emails'],
        'taxRut' => ['taxpayerTypeId', 'vatResponsibility', 'legislationTypeId', 'taxProfile.rutFormNumber', 'taxProfile.rutFormConcept', 'taxProfile.rutDocumentDate', 'taxProfile.rutGeneratedAt'],
        'taxResponsibilities' => ['taxRegimeTypeId', 'taxProfile.responsibilities'],
        'taxActivities' => ['taxProfile.activities'],
        'taxAdvanced' => ['taxProfile.incomeTaxFiler', 'taxProfile.taxResidencyStatus', 'taxProfile.taxResidenceCountryId', 'taxProfile.article383Option', 'taxProfile.qualifications'],
        'municipalProfiles' => ['taxProfile.municipalProfiles'],
    ];

    /** Grupos del perfil tributario: fuera del alcance del módulo si sus tipos no piden ese formulario. */
    public const TAX_GROUPS = ['taxRut', 'taxResponsibilities', 'taxActivities', 'taxAdvanced', 'municipalProfiles'];

    /** Valores que no cuentan como dato: lo desconocido se completa. */
    private const EMPTY_VALUES = ['', 'undetermined'];

    /**
     * El tercero es compartido si no tiene tipos (tercero base) o si tiene
     * alguno que no es del módulo. Con solo tipos del módulo, el módulo es su dueño.
     *
     * @param  list<int>  $typeIds
     * @param  list<int>  $moduleTypeIds
     */
    public function isShared(array $typeIds, array $moduleTypeIds): bool
    {
        $typeIds = array_map('intval', $typeIds);

        return $typeIds === [] || array_diff($typeIds, array_map('intval', $moduleTypeIds)) !== [];
    }

    /**
     * Grupos con algún dato en el estado guardado del tercero.
     *
     * @param  array<string, mixed>  $current
     * @return list<string>
     */
    public function filledGroups(array $current): array
    {
        $filled = [];
        foreach (self::GROUPS as $group => $members) {
            foreach ($members as $member) {
                if ($this->filled($this->get($current, $member))) {
                    $filled[] = $group;
                    break;
                }
            }
        }

        return $filled;
    }

    /**
     * Copia en la entrada los valores guardados de los grupos indicados: lo que
     * llegó para ellos se descarta y el resto de la entrada se conserva.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $current
     * @param  list<string>  $groups
     * @return array<string, mixed>
     */
    public function keepCurrent(array $input, array $current, array $groups): array
    {
        foreach ($groups as $group) {
            foreach (self::GROUPS[$group] ?? [] as $member) {
                $input = $this->set($input, $member, $this->get($current, $member));
            }
        }

        return $input;
    }

    public function filled(mixed $value): bool
    {
        if ($value === null || $value === []) {
            return false;
        }
        if (is_array($value)) {
            return true;
        }

        return ! in_array(trim((string) $value), self::EMPTY_VALUES, true);
    }

    /** @param array<string, mixed> $data */
    private function get(array $data, string $key): mixed
    {
        if (! str_starts_with($key, 'taxProfile.')) {
            return $data[$key] ?? null;
        }
        $profile = $data['taxProfile'] ?? null;

        return is_array($profile) ? ($profile[substr($key, 11)] ?? null) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function set(array $data, string $key, mixed $value): array
    {
        if (! str_starts_with($key, 'taxProfile.')) {
            $data[$key] = $value;

            return $data;
        }
        $profile = is_array($data['taxProfile'] ?? null) ? $data['taxProfile'] : [];
        $profile[substr($key, 11)] = $value;
        $data['taxProfile'] = $profile;

        return $data;
    }
}
