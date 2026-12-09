<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\ValueObjects;

/**
 * Datos de la extensión Empleado de un tercero (`irs_employees`): personales,
 * entidades de seguridad social y pago, y tallas. La identidad, la dirección, los
 * correos, la foto, la firma y los documentos son del tercero base; las
 * condiciones laborales, del módulo de Contratos.
 */
final readonly class EmployeeData
{
    public function __construct(
        public ?string $birthDate,
        public ?int $genderId,
        public ?int $bloodTypeId,
        public ?string $payrollEmail,
        public ?string $costCenterCode,
        public ?int $bankId,
        public ?int $accountTypeId,
        public ?string $accountNumber,
        public ?int $epsId,
        public ?string $affiliationDateEps,
        public ?int $arlId,
        public ?string $affiliationDateArl,
        public ?int $levelArl,
        public ?int $afpId,
        public ?string $affiliationDateAfp,
        public ?int $ccfId,
        public ?string $affiliationDateCcf,
        public ?int $layoffId,
        public ?string $affiliationDateLayoff,
        public ?int $contributingTypeId,
        public ?int $contributingSubTypeId,
        public ?string $pants,
        public ?string $shirts,
        public ?string $shoes,
        public ?string $sizesDate,
    ) {}

    /**
     * Desde el bloque `extensions.employees` del formulario (camelCase).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $int = static fn (mixed $value): ?int => $value === null || $value === '' || (int) $value <= 0 ? null : (int) $value;
        $string = static fn (mixed $value): ?string => $value === null || trim((string) $value) === '' ? null : trim((string) $value);
        $date = static fn (mixed $value): ?string => $value === null || trim((string) $value) === '' ? null : substr(trim((string) $value), 0, 10);

        return new self(
            birthDate: $date($data['birthDate'] ?? null),
            genderId: $int($data['genderId'] ?? null),
            bloodTypeId: $int($data['bloodTypeId'] ?? null),
            payrollEmail: $string($data['payrollEmail'] ?? null),
            costCenterCode: $string($data['costCenterCode'] ?? null),
            bankId: $int($data['bankId'] ?? null),
            accountTypeId: $int($data['accountTypeId'] ?? null),
            accountNumber: $string($data['accountNumber'] ?? null),
            epsId: $int($data['epsId'] ?? null),
            affiliationDateEps: $date($data['affiliationDateEps'] ?? null),
            arlId: $int($data['arlId'] ?? null),
            affiliationDateArl: $date($data['affiliationDateArl'] ?? null),
            levelArl: $int($data['levelArl'] ?? null),
            afpId: $int($data['afpId'] ?? null),
            affiliationDateAfp: $date($data['affiliationDateAfp'] ?? null),
            ccfId: $int($data['ccfId'] ?? null),
            affiliationDateCcf: $date($data['affiliationDateCcf'] ?? null),
            layoffId: $int($data['layoffId'] ?? null),
            affiliationDateLayoff: $date($data['affiliationDateLayoff'] ?? null),
            contributingTypeId: $int($data['contributingTypeId'] ?? null),
            contributingSubTypeId: $int($data['contributingSubTypeId'] ?? null),
            pants: $string($data['pants'] ?? null),
            shirts: $string($data['shirts'] ?? null),
            shoes: $string($data['shoes'] ?? null),
            sizesDate: $date($data['sizesDate'] ?? null),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** Valor de un campo por su código del catálogo (p. ej. `arlId`). */
    public function valueOf(string $field): mixed
    {
        return property_exists($this, $field) ? $this->{$field} : null;
    }
}
