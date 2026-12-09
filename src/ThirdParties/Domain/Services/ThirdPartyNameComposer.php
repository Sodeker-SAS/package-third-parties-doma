<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

/**
 * Arma el nombre del tercero según el CÓDIGO DIAN de su tipo de identificación
 * (no por id: los ids cambian entre empresas):
 *  - sin tipo de identificación: manda el nombre libre;
 *  - NIT (31): nombre = razón social, con DV;
 *  - cualquier otro: nombre = nombres + apellidos; solo la cédula (13) conserva el DV, opcional.
 * El nombre de búsqueda es «identificación - nombre» (sin DV).
 */
final class ThirdPartyNameComposer
{
    public const IDENTIFICATION_CODE_NIT = '31';

    public const IDENTIFICATION_CODE_CITIZEN_ID = '13';

    /**
     * @return array{fullName: string, searchName: string, firstName: ?string, otherName: ?string, firstLastName: ?string, secondLastName: ?string, companyName: ?string, dv: ?string}
     */
    public function compose(
        ?string $identificationCode,
        ?string $identificationNumber,
        ?string $fullName,
        ?string $companyName,
        ?string $firstName,
        ?string $otherName,
        ?string $firstLastName,
        ?string $secondLastName,
        ?string $dv,
    ): array {
        $clean = static fn (?string $value): ?string => $value === null || trim($value) === '' ? null : trim($value);
        $join = static fn (array $parts): string => trim(implode(' ', array_filter($parts, static fn ($part) => $part !== null && $part !== '')));

        if ($identificationCode === null) {
            $name = (string) $clean($fullName);

            return $this->result($identificationNumber, $name, null, null, null, null, null, null);
        }

        if ($identificationCode === self::IDENTIFICATION_CODE_NIT) {
            $name = (string) $clean($companyName);

            return $this->result($identificationNumber, $name, null, null, null, null, $name, $clean($dv));
        }

        $first = $clean($firstName);
        $other = $clean($otherName);
        $last = $clean($firstLastName);
        $secondLast = $clean($secondLastName);
        $keepDv = $identificationCode === self::IDENTIFICATION_CODE_CITIZEN_ID ? $clean($dv) : null;

        return $this->result($identificationNumber, $join([$first, $other, $last, $secondLast]), $first, $other, $last, $secondLast, null, $keepDv);
    }

    /** @return array{fullName: string, searchName: string, firstName: ?string, otherName: ?string, firstLastName: ?string, secondLastName: ?string, companyName: ?string, dv: ?string} */
    private function result(?string $identification, string $name, ?string $first, ?string $other, ?string $last, ?string $secondLast, ?string $company, ?string $dv): array
    {
        $identification = trim((string) $identification);
        $searchName = $identification !== '' && $name !== '' ? $identification.' - '.$name : trim($identification.' '.$name);

        return [
            'fullName' => $name,
            'searchName' => $searchName,
            'firstName' => $first,
            'otherName' => $other,
            'firstLastName' => $last,
            'secondLastName' => $secondLast,
            'companyName' => $company,
            'dv' => $dv,
        ];
    }
}
