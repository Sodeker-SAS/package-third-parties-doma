<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/**
 * Respuesta de tres estados. Lo desconocido es «sin determinar» y nunca se lee
 * como «no»: la operación que lo necesite debe pedir revisión.
 */
enum TriState: string
{
    case Yes = 'yes';
    case No = 'no';
    case Undetermined = 'undetermined';

    public static function fromNullable(mixed $value): self
    {
        if ($value === true || $value === 1 || $value === '1') {
            return self::Yes;
        }
        if ($value === false || $value === 0 || $value === '0') {
            return self::No;
        }

        return self::tryFrom((string) $value) ?? self::Undetermined;
    }

    public function isDetermined(): bool
    {
        return $this !== self::Undetermined;
    }

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Sí',
            self::No => 'No',
            self::Undetermined => 'Sin determinar',
        };
    }
}
