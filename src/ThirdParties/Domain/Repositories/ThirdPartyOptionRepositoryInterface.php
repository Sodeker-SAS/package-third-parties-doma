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
     * nombre lo contiene, sin los marcadores reservados. Con `$typeCodes`, solo los
     * que tengan al menos uno de esos tipos (códigos en mayúscula, ya depurados).
     *
     * @param  list<string>|null  $typeCodes
     * @return list<array{id: int, name: string, identification: string}>
     */
    public function searchActive(string $term, int $limit, ?array $typeCodes = null): array;

    /**
     * Terceros por id, activos o no: sirven para pintar una opción ya guardada.
     *
     * @param  list<int>  $ids
     * @return array<int, array{id: int, name: string, identification: string}>
     */
    public function findByIds(array $ids): array;

    /**
     * De estos terceros, los que tienen un vínculo vigente con alguno de estos tipos.
     *
     * @param  list<int>  $ids
     * @param  list<string>  $typeCodes  códigos en mayúscula, ya depurados
     * @return list<int>
     */
    public function idsWithTypes(array $ids, array $typeCodes): array;
}
