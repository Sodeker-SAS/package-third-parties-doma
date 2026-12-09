<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\LegislationTypeCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;

final class ListLegislationTypesHandler
{
    public function __construct(private LegislationTypeRepositoryInterface $repo) {}

    public function handle(): LegislationTypeCollectionDTO
    {
        $result = $this->repo->list();

        // dd($result);
        return LegislationTypeCollectionDTO::fromDomain(
            entities: $result['data'],
            total: $result['total'],
        );
    }
}
