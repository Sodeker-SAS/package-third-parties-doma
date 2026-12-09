<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Contracts;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\TaxProfileAtDateDTO;

/**
 * Perfil tributario vigente a una fecha (motor de reglas): versión nacional,
 * responsabilidades, actividades, condiciones y perfiles municipales vigentes, y
 * `missing` con los atributos decisivos sin determinar. No asigna tarifas,
 * retenciones ni cuentas.
 */
interface ResolveThirdPartyTaxProfileAtDateContract
{
    public function execute(int $thirdPartyId, \DateTimeInterface $date): TaxProfileAtDateDTO;
}
