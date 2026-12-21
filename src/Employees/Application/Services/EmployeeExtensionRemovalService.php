<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionRemovalContract;

/**
 * Extensión Empleado al eliminar el tercero: un colaborador con contratos, nómina,
 * vacaciones, novedades u otro uso impide eliminarlo; uno sin usos se borra
 * lógicamente con el tercero, con sus familiares y su escolaridad.
 */
final class EmployeeExtensionRemovalService implements ThirdPartyExtensionRemovalContract
{
    public function __construct(private EmployeeExtensionRepositoryInterface $employees) {}

    public function isInUse(int $thirdPartyId): bool
    {
        return $this->employees->isUsedOutsideExtension($thirdPartyId);
    }

    public function softDelete(int $thirdPartyId, \DateTimeInterface $at): void
    {
        $this->employees->softDeleteByThirdPartyId($thirdPartyId, $at);
    }
}
