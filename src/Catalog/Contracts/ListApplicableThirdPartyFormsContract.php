<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;

/**
 * Formularios del catálogo de terceros con los campos que la empresa en uso
 * puede usar (sin los que dependen de una app que no tiene contratada).
 */
interface ListApplicableThirdPartyFormsContract
{
    /** @return list<ThirdPartyFormDTO> en orden */
    public function execute(): array;
}
