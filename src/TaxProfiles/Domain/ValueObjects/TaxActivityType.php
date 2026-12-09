<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/** Clase de actividad económica (CIIU) en el RUT. */
enum TaxActivityType: string
{
    case Main = 'main';
    case Secondary = 'secondary';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Main => 'Principal',
            self::Secondary => 'Secundaria',
            self::Other => 'Otra',
        };
    }
}
