<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/** Concepto del formulario RUT (casilla 25). */
enum RutFormConcept: string
{
    case Registration = 'registration';
    case Update = 'update';

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Inscripción',
            self::Update => 'Actualización',
        };
    }
}
