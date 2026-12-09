<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyActiveCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class ListThirdPartiesActiveStatusService
{
    public function __construct(private ThirdPartyRepositoryInterface $repository) {}

    public function execute(): array
    {
        $result = $this->repository->listAllActive();

        $collection = ThirdPartyActiveCollectionDTO::fromArray(
            items: $result['data'],
        );

        return $collection->toArray();
    }
}
