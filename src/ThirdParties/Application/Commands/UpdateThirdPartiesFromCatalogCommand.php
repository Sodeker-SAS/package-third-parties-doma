<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

final class UpdateThirdPartiesFromCatalogCommand
{
    /**
     * @param  list<mixed>  $thirdParties  terceros en el formato de la API (snake_case,
     *                                     catálogos por código), cada uno con su `ref` opcional
     */
    public function __construct(
        public readonly array $thirdParties,
        public readonly string $actorUuid,
    ) {}
}
