<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Contracts;

use Sodeker\ThirdParties\Employees\Application\DTOs\EmployeeExtensionDTO;

/** Extensión Empleado de un tercero (formulario y ficha), o null si no la tiene. */
interface GetEmployeeExtensionContract
{
    public function execute(int $thirdPartyId): ?EmployeeExtensionDTO;
}
