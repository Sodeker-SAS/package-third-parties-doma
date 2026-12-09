<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

/**
 * Apps que tiene contratadas la empresa en uso, Suite incluida. Con ellas se
 * decide qué campos del catálogo puede usar (p. ej. el centro de costo, de SAT)
 * y qué módulos extensión de terceros pueden recibir tipos.
 */
interface ListContractedAppsContract
{
    /** @return list<string> slugs */
    public function execute(): array;
}
