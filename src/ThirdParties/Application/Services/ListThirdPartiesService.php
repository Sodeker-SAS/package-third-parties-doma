<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class ListThirdPartiesService
{
    public function __construct(private ThirdPartyRepositoryInterface $repository) {}

    public function execute(): array
    {
        $result = $this->repository->list();

        $collection = ThirdPartyCollectionDTO::fromDomain(
            entities: $result['data'],
            total: $result['total'],
        );

        return $collection->toArrayIndex();
    }
}
