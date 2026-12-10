<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Gateways;

/**
 * Permisos del usuario actual en un módulo, según la autorización de la app:
 * Casbin en Suite y la Suite (`SuiteAuthorizationContract`) en las apps hijas.
 * Sin adaptador registrado, el paquete niega todo (falla cerrado).
 */
interface ModulePermissionGatewayInterface
{
    public function can(string $moduleCode, string $action): bool;
}
