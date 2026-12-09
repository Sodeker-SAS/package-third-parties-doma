<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Catalog\Contracts\ThirdPartyFieldDataContract;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeCatalogRepositoryInterface;

/**
 * Confirma al catálogo si la empresa tiene centros de costos activos: sin ellos,
 * el campo Centro Costos del Colaborador no se pinta ni se exige.
 */
final class ActiveCostCentersFieldDataService implements ThirdPartyFieldDataContract
{
    public function __construct(private readonly EmployeeCatalogRepositoryInterface $catalog) {}

    public function key(): string
    {
        return 'activeCostCenters';
    }

    public function exists(): bool
    {
        return $this->catalog->hasActiveCostCenters();
    }
}
