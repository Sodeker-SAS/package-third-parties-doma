<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\LegislationTypeDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;

final class PaginateLegislationTypesForApiService
{
    public function __construct(private readonly LegislationTypeRepositoryInterface $repository) {}

    public function execute(array $filters, ?int $page, ?int $perPage, ?string $sort = null): array
    {
        $map = static fn ($item): array => LegislationTypeDTO::fromDomain($item)->toApiArray();
        if ($page === null || $perPage === null) {
            $r = $this->repository->getAll($filters, $sort);

            return ['data' => array_map($map, $r['data']), 'meta' => ['total' => $r['total']]];
        }$r = $this->repository->paginate($filters, $page, $perPage, $sort);
        $perPage = max(1, $perPage);

        return ['data' => array_map($map, $r['data']), 'meta' => ['total' => $r['total'], 'current_page' => $page, 'per_page' => $perPage, 'last_page' => (int) max(1, ceil($r['total'] / $perPage))]];
    }
}
