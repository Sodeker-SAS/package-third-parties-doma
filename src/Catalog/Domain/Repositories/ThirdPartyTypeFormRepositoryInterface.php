<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\Repositories;

use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyTypeForms;

/** Tipos tercero de la empresa con sus módulos y los formularios que piden (base tenant). */
interface ThirdPartyTypeFormRepositoryInterface
{
    /** @return list<ThirdPartyTypeForms> los tipos sin borrar, con sus formularios y módulos activos */
    public function all(): array;
}
