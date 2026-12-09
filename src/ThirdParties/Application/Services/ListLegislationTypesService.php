<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\LegislationTypeCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;

final class ListLegislationTypesService
{
    public function __construct(private LegislationTypeRepositoryInterface $repository) {}

    public function execute(): array
    {
        $result = $this->repository->list();
        $collection = LegislationTypeCollectionDTO::fromDomain(
            entities: $result['data'],
            total: $result['total'],
        );

        return $collection->toArray();
    }
}
