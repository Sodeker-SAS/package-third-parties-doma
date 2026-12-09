<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Services;

use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxProfileVersion;
use Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions\InvalidTaxProfileException;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxProfileAttributes;

/**
 * Decide cómo queda el historial del perfil nacional al recibir atributos nuevos
 * con su «Vigente desde»:
 *  - sin versión: se abre la primera;
 *  - sin cambios: nada;
 *  - solo datos del documento RUT, o la misma fecha de la vigente: se corrige la vigente;
 *  - cambio tributario con fecha posterior: se cierra la vigente el día anterior y se abre otra.
 * Una fecha anterior a la vigente o futura se rechaza: no hay intervalos que se crucen.
 */
final class TaxProfileVersioning
{
    public const NONE = 'none';

    public const OPEN_FIRST = 'open_first';

    public const CORRECT_CURRENT = 'correct_current';

    public const CLOSE_AND_OPEN = 'close_and_open';

    public function decide(
        ?TaxProfileVersion $current,
        TaxProfileAttributes $incoming,
        \DateTimeImmutable $effectiveDate,
        \DateTimeImmutable $today,
    ): string {
        if ($effectiveDate->setTime(0, 0) > $today->setTime(0, 0)) {
            throw new InvalidTaxProfileException('«Vigente desde» no puede ser una fecha futura.');
        }

        if ($current === null) {
            return self::OPEN_FIRST;
        }

        if ($current->attributes()->equals($incoming)) {
            return self::NONE;
        }

        $sameDay = $effectiveDate->format('Y-m-d') === $current->validFrom()->format('Y-m-d');
        if ($sameDay || ! $incoming->differsInTaxTermsFrom($current->attributes())) {
            return self::CORRECT_CURRENT;
        }

        if ($effectiveDate < $current->validFrom()) {
            throw new InvalidTaxProfileException(
                '«Vigente desde» no puede ser anterior al '.$current->validFrom()->format('Y-m-d').', inicio de la versión vigente.'
            );
        }

        return self::CLOSE_AND_OPEN;
    }
}
