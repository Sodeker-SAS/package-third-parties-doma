<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Gateways;

use Sodeker\ThirdParties\ThirdParties\Domain\Gateways\ModulePermissionGatewayInterface;

/** Adaptador por defecto: la app no registró el suyo, así que no concede nada. */
final class DenyAllModulePermissionGateway implements ModulePermissionGatewayInterface
{
    public function can(string $moduleCode, string $action): bool
    {
        return false;
    }
}
