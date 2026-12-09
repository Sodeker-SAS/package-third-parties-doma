<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\Repositories;

use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormDefinition;

/** Catálogo de formularios de terceros, definido en el código del paquete. */
interface ThirdPartyFormCatalogRepositoryInterface
{
    /** @return list<ThirdPartyFormDefinition> en orden */
    public function all(): array;
}
