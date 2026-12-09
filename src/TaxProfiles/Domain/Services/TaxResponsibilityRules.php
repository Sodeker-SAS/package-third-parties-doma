<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Services;

use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxResponsibility;
use Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions\InvalidTaxProfileException;

/**
 * Reglas de las responsabilidades del RUT de un tercero:
 *  - el mismo código no puede tener vigencias que se crucen;
 *  - dos responsabilidades incompatibles (pares del catálogo) no pueden estar
 *    vigentes a la vez.
 */
final class TaxResponsibilityRules
{
    /**
     * @param  list<TaxResponsibility>  $responsibilities
     * @param  list<array{0: int, 1: int}>  $incompatiblePairs
     * @param  array<int, string>  $descriptions  id → «código descripción», para el mensaje
     */
    public function assertValid(array $responsibilities, array $incompatiblePairs, array $descriptions = []): void
    {
        $name = static fn (int $id): string => $descriptions[$id] ?? "#{$id}";
        $incompatible = [];
        foreach ($incompatiblePairs as [$a, $b]) {
            $incompatible[$a][$b] = true;
            $incompatible[$b][$a] = true;
        }

        $count = count($responsibilities);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $left = $responsibilities[$i];
                $right = $responsibilities[$j];
                if (! $left->validity()->overlaps($right->validity())) {
                    continue;
                }
                if ($left->taxRegimeTypeId() === $right->taxRegimeTypeId()) {
                    throw new InvalidTaxProfileException('La responsabilidad '.$name($left->taxRegimeTypeId()).' tiene vigencias que se cruzan.');
                }
                if (isset($incompatible[$left->taxRegimeTypeId()][$right->taxRegimeTypeId()])) {
                    throw new InvalidTaxProfileException(
                        'Las responsabilidades '.$name($left->taxRegimeTypeId()).' y '.$name($right->taxRegimeTypeId()).' no pueden estar vigentes a la vez.'
                    );
                }
            }
        }
    }
}
