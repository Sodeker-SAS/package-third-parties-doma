<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/** De dónde sale una responsabilidad: del RUT o de una decisión manual. */
enum TaxResponsibilitySource: string
{
    case Rut = 'rut';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Rut => 'RUT',
            self::Manual => 'Manual',
        };
    }
}
