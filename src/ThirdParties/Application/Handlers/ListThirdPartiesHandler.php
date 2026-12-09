<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class ListThirdPartiesHandler
{
    public function __construct(private ThirdPartyRepositoryInterface $repo) {}

    public function handle(array $filters, int $page, int $perPage): ThirdPartyCollectionDTO
    {
        $result = $this->repo->paginate($filters, $page, $perPage);

        return ThirdPartyCollectionDTO::fromDomain(
            entities: $result['data'],
            total: $result['total'],
            page: $page,
            perPage: $perPage,
        );
    }
}
