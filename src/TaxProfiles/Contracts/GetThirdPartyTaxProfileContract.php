<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Contracts;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileDTO;

/** Perfil tributario de un tercero para el formulario y la ficha, con historial y bitácora. */
interface GetThirdPartyTaxProfileContract
{
    public function execute(int $thirdPartyId): ThirdPartyTaxProfileDTO;
}
