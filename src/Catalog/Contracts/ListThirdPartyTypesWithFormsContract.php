<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyTypeDTO;

/**
 * Tipos tercero de la empresa con los módulos que los usan, los formularios que
 * piden y los campos que exigen en ellos. Es lo que necesita el formulario de
 * terceros para abrir pestañas y marcar obligatorios.
 */
interface ListThirdPartyTypesWithFormsContract
{
    /** @return list<ThirdPartyTypeDTO> */
    public function execute(bool $onlyActive = true): array;
}
