<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/** Régimen de ICA en un municipio. PENDIENTE DE APROBACIÓN CONTABLE. */
enum MunicipalIcaRegime: string
{
    case Ordinary = 'ordinary';
    case Simplified = 'simplified';
    case Simple = 'simple';

    public function label(): string
    {
        return match ($this) {
            self::Ordinary => 'Ordinario',
            self::Simplified => 'Simplificado',
            self::Simple => 'Régimen SIMPLE',
        };
    }
}
