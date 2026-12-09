<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\Repositories;

/** Catálogos de la empresa que usa la extensión Empleado (lectura). */
interface EmployeeCatalogRepositoryInterface
{
    /** @return list<array{id: int, description: string}> */
    public function genders(): array;

    /** @return list<array{id: int, description: string}> */
    public function bloodTypes(): array;

    /** @return list<array{id: int, description: string}> */
    public function accountTypes(): array;

    /** @return list<array{id: int, description: string}> */
    public function contributingTypes(): array;

    /** Niveles de riesgo ARL parametrizados (`arl_level_N`). @return list<array{id: int, description: string, value: ?string}> */
    public function arlLevels(): array;

    /** ¿La empresa tiene centros de costos activos? Sin SAT no tiene ninguno. */
    public function hasActiveCostCenters(): bool;

    /** Centros de costos activos por código (prefijo) o nombre. @return list<array{code: string, name: string}> */
    public function searchCostCenters(string $term, int $limit = 20): array;

    /** El centro de costos guardado, para pintar su opción al editar. @return array{code: string, name: string}|null */
    public function costCenterOption(?string $code): ?array;
}
