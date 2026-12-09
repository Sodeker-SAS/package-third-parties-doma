<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

interface ThirdPartiesListRepositoryInterface
{
    /**
     * Lista `shd_third_parties` con filtros por columna, búsqueda global,
     * filtro por tipo(s) de tercero y paginación OPCIONAL.
     *
     * @param  array<string, mixed>  $query  filtros + (opcional) page, per_page, match_any
     * @return array{success: bool, data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function list(array $query): array;
}
