<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\Services;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Application\Handlers\SaveThirdPartyTaxProfileHandler;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;

final class SaveThirdPartyTaxProfileService implements SaveThirdPartyTaxProfileContract
{
    public function __construct(private SaveThirdPartyTaxProfileHandler $handler) {}

    public function save(int $thirdPartyId, ThirdPartyTaxProfileInputDTO $input, string $actorUuid, bool $canEditAdvanced = false): void
    {
        $this->handler->handle($thirdPartyId, $input, $actorUuid, $canEditAdvanced);
    }
}
