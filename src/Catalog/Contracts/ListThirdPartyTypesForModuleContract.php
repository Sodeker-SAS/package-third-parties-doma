<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

/**
 * Tipos tercero activos de la empresa que usa un módulo extensión de terceros
 * (los que Sódeker le asoció en Tipos Tercero). Sin ninguno, el módulo no puede
 * crear terceros: su configuración está incompleta.
 */
interface ListThirdPartyTypesForModuleContract
{
    /** @return list<int> ids de los tipos activos */
    public function execute(string $moduleCode): array;
}
