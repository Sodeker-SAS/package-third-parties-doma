<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\Repositories;

/** La empresa de la conexión tenant en uso (HTTP, cola o consola). */
interface CurrentTenantRepositoryInterface
{
    public function id(): ?int;

    /** @return list<string> slugs de las apps que la empresa tiene contratadas, Suite incluida */
    public function contractedAppSlugs(): array;
}
