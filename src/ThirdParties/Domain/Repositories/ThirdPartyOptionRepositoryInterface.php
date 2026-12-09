<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/**
 * Terceros como opciones de un autocompletar: `{ id, name, identification }`.
 */
interface ThirdPartyOptionRepositoryInterface
{
    /**
     * Terceros activos cuyo número de identificación empieza por `$term` o cuyo
     * nombre lo contiene, sin los marcadores reservados.
     *
     * @return list<array{id: int, name: string, identification: string}>
     */
    public function searchActive(string $term, int $limit): array;

    /**
     * Terceros por id, activos o no: sirven para pintar una opción ya guardada.
     *
     * @param  list<int>  $ids
     * @return array<int, array{id: int, name: string, identification: string}>
     */
    public function findByIds(array $ids): array;
}
