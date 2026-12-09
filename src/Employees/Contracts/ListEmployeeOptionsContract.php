<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Contracts;

/**
 * Opciones de la extensión Empleado: géneros, tipos de sangre, tipos de cuenta,
 * tipos de cotizante, niveles ARL y parentescos.
 */
interface ListEmployeeOptionsContract
{
    /** @return array<string, list<array<string, mixed>>> */
    public function execute(): array;
}
