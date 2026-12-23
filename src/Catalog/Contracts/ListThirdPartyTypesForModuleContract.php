<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

/**
 * Tipos tercero de la empresa que usa un módulo extensión de terceros (los que
 * Sódeker le asoció en Tipos Tercero).
 *
 * - Para crear terceros, solo los activos (por defecto). Sin ninguno, el módulo no
 *   puede crear: su configuración está incompleta.
 * - Para listar o editar los que ya existen, también los inactivos
 *   (`onlyActive: false`): un tipo inactivo no se asigna a terceros nuevos, pero
 *   los que ya lo tienen siguen igual.
 */
interface ListThirdPartyTypesForModuleContract
{
    /** @return list<int> ids de los tipos */
    public function execute(string $moduleCode, bool $onlyActive = true): array;
}
