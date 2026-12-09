<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty as ThirdPartyEntity;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartiesListRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

/**
 * Listado shared de terceros. Réplica del listado de terceros de DataBridge (SAT):
 * filtros por columna + búsqueda global + filtro por tipo(s) de tercero +
 * paginación OPCIONAL + salida enriquecida en `camelCase`.
 *
 * Reutiliza la hidratación rica ya probada del repositorio del módulo
 * (`getAll` / `paginate`: joins de catálogo + agregados de tipos/regímenes) y solo
 * la envuelve en la forma `success / data / meta` del estándar de contratos.
 */
final class EloquentThirdPartiesListRepository implements ThirdPartiesListRepositoryInterface
{
    public function __construct(
        private readonly ThirdPartyRepositoryInterface $repository,
    ) {}

    public function list(array $query): array
    {
        $page = isset($query['page']) ? (int) $query['page'] : null;
        $perPage = isset($query['per_page']) ? (int) $query['per_page'] : null;
        $filters = array_diff_key($query, array_flip(['page', 'per_page', 'match_any']));

        // Sin page/per_page -> TODOS los registros, sin límite.
        if ($page === null || $perPage === null) {
            $result = $this->repository->getAll($filters);

            return [
                'success' => true,
                'data' => $this->mapRows($result['data']),
                'meta' => ['total' => (int) $result['total']],
            ];
        }

        $result = $this->repository->paginate($filters, $page, $perPage);
        $total = (int) $result['total'];
        $perPage = max(1, $perPage);
        $lastPage = (int) max(1, (int) ceil($total / $perPage));

        return [
            'success' => true,
            'data' => $this->mapRows($result['data']),
            'meta' => [
                'total' => $total,
                'current_page' => $page,
                'per_page' => $perPage,
                'last_page' => $lastPage,
            ],
        ];
    }

    /**
     * @param  list<ThirdPartyEntity>  $entities
     * @return list<array<string, mixed>>
     */
    private function mapRows(array $entities): array
    {
        return array_map(static function (ThirdPartyEntity $entity): array {
            $row = ThirdPartyDTO::fromDomain($entity)->toArray();
            unset($row['changeHistory']);

            return $row;
        }, $entities);
    }
}
