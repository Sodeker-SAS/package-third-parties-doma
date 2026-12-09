<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/**
 * ¿Otro registro de la empresa usa este tercero? Se pregunta solo por el tercero
 * que el usuario intenta eliminar, no al abrir el listado.
 */
interface ThirdPartyUsageRepositoryInterface
{
    public function isInUse(int $thirdPartyId): bool;
}
