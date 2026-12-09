<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class PaginateThirdPartiesForApiService
{
    public function __construct(
        private readonly ThirdPartyRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $filters  Campos del modelo, search, include_change_history
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, int>}
     */
    public function execute(array $filters, ?int $page, ?int $perPage): array
    {
        $mapRow = static function ($entity): array {
            $row = ThirdPartyDTO::fromDomain($entity)->toArray();
            unset($row['changeHistory']);

            return $row;
        };

        if ($page === null || $perPage === null) {
            $result = $this->repository->getAll($filters);

            return [
                'data' => array_map($mapRow, $result['data']),
                'meta' => ['total' => $result['total']],
            ];
        }

        $result = $this->repository->paginate($filters, $page, $perPage);
        $total = $result['total'];
        $perPage = max(1, $perPage);
        $lastPage = (int) max(1, (int) ceil($total / $perPage));

        return [
            'data' => array_map($mapRow, $result['data']),
            'meta' => [
                'total' => $total,
                'current_page' => $page,
                'per_page' => $perPage,
                'last_page' => $lastPage,
            ],
        ];
    }
}
