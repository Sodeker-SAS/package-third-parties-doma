<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Contracts;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions\InvalidTaxProfileException;

/**
 * Guarda el perfil tributario de un tercero (versión nacional con vigencia,
 * responsabilidades, actividades y, con `canEditAdvanced`, el bloque avanzado).
 *
 * @throws InvalidTaxProfileException
 */
interface SaveThirdPartyTaxProfileContract
{
    public function save(int $thirdPartyId, ThirdPartyTaxProfileInputDTO $input, string $actorUuid, bool $canEditAdvanced = false): void;
}
