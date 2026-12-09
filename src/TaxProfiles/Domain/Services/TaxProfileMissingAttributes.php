<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Services;

use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxProfileAttributes;

/**
 * Atributos decisivos que siguen sin determinar a una fecha. La operación que
 * evalúa al tercero (motor de reglas) debe pedir revisión en lugar de suponer.
 */
final class TaxProfileMissingAttributes
{
    /** @return list<string> */
    public function for(?TaxProfileAttributes $attributes, int $currentResponsibilities): array
    {
        if ($attributes === null) {
            return ['profile'];
        }

        $missing = [];
        if ($attributes->taxpayerTypeId === null) {
            $missing[] = 'taxpayerType';
        }
        if ($attributes->vatResponsibility === null) {
            $missing[] = 'vatResponsibility';
        }
        if (! $attributes->incomeTaxFiler->isDetermined()) {
            $missing[] = 'incomeTaxFiler';
        }
        if (! $attributes->taxResidencyStatus->isDetermined()) {
            $missing[] = 'taxResidencyStatus';
        }
        if ($currentResponsibilities === 0) {
            $missing[] = 'responsibilities';
        }

        return $missing;
    }
}
