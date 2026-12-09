<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/** Residencia fiscal del tercero. */
enum TaxResidencyStatus: string
{
    case Resident = 'resident';
    case NonResident = 'non_resident';
    case Undetermined = 'undetermined';

    public static function fromNullable(mixed $value): self
    {
        return self::tryFrom((string) $value) ?? self::Undetermined;
    }

    public function isDetermined(): bool
    {
        return $this !== self::Undetermined;
    }

    public function label(): string
    {
        return match ($this) {
            self::Resident => 'Residente',
            self::NonResident => 'No residente',
            self::Undetermined => 'Sin determinar',
        };
    }
}
