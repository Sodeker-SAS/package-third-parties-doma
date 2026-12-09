<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartiesFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyBatchItemResult;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartiesFromCatalogHandler;
use Sodeker\ThirdParties\ThirdParties\Contracts\CreateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Puerta de salida de la creación por lotes: la usan el API de Suite
 * (POST third-parties/store) y las apps que crean terceros en local.
 */
final class CreateThirdPartiesFromCatalogService implements CreateThirdPartiesFromCatalogContract
{
    public function __construct(
        private readonly CreateThirdPartiesFromCatalogHandler $createThirdParties,
    ) {}

    public function execute(array $thirdParties, string $actorUuid, CreationSource $creationSource = CreationSource::Api): array
    {
        $result = $this->createThirdParties->handle(new CreateThirdPartiesFromCatalogCommand(
            array_values($thirdParties),
            $actorUuid,
            $creationSource,
            atomic: true,
        ));

        return [
            'success' => ! $result->hasInvalid(),
            'created' => $result->count(ThirdPartyBatchItemResult::CREATED),
            'existing' => $result->count(ThirdPartyBatchItemResult::EXISTING),
            'errors' => $result->errors(),
            'results' => $result->toArray(),
        ];
    }
}
