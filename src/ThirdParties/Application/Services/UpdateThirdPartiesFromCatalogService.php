<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartiesFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyBatchItemResult;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\UpdateThirdPartiesFromCatalogHandler;
use Sodeker\ThirdParties\ThirdParties\Contracts\UpdateThirdPartiesFromCatalogContract;

/**
 * Puerta de salida de la actualización por lotes: la usan el API de Suite
 * (POST third-parties/update) y las apps que actualizan terceros en local.
 */
final class UpdateThirdPartiesFromCatalogService implements UpdateThirdPartiesFromCatalogContract
{
    public function __construct(
        private readonly UpdateThirdPartiesFromCatalogHandler $updateThirdParties,
    ) {}

    public function execute(array $thirdParties, string $actorUuid): array
    {
        $result = $this->updateThirdParties->handle(new UpdateThirdPartiesFromCatalogCommand(
            array_values($thirdParties),
            $actorUuid,
        ));

        return [
            'success' => ! $result->hasInvalid(),
            'updated' => $result->count(ThirdPartyBatchItemResult::UPDATED),
            'unchanged' => $result->count(ThirdPartyBatchItemResult::UNCHANGED),
            'errors' => $result->errors(),
            'results' => $result->toArray(),
        ];
    }
}
