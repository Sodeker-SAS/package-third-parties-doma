<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class SearchThirdPartiesService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repository
    ) {}

    public function execute(
        string $query,
        array $fields,
        int $limit
    ): array {
        $result = $this->repository->search(
            query: $query,
            fields: $fields,
            limit: $limit
        );

        $collection = ThirdPartyCollectionDTO::fromDomain(
            entities: $result['data'],
            total: $result['total'],
        );

        return $collection->toArrayIndex();
    }
}
