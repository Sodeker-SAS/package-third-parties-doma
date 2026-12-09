<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\ValueObjects;

/** Parentesco de un familiar del empleado. */
enum Kinship: string
{
    case Conyuge = 'conyuge';
    case CompaneroPermanente = 'companero_permanente';
    case Hijo = 'hijo';
    case Padre = 'padre';
    case Madre = 'madre';
    case Hermano = 'hermano';
    case Abuelo = 'abuelo';
    case Nieto = 'nieto';
    case Tio = 'tio';
    case Primo = 'primo';
    case Sobrino = 'sobrino';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Conyuge => 'Cónyuge',
            self::CompaneroPermanente => 'Compañero(a) Permanente',
            self::Hijo => 'Hijo(a)',
            self::Padre => 'Padre',
            self::Madre => 'Madre',
            self::Hermano => 'Hermano(a)',
            self::Abuelo => 'Abuelo(a)',
            self::Nieto => 'Nieto(a)',
            self::Tio => 'Tío(a)',
            self::Primo => 'Primo(a)',
            self::Sobrino => 'Sobrino(a)',
            self::Otro => 'Otro',
        };
    }

    /** @return list<array{id: string, description: string}> */
    public static function options(): array
    {
        return array_map(static fn (self $kinship): array => ['id' => $kinship->value, 'description' => $kinship->label()], self::cases());
    }
}
