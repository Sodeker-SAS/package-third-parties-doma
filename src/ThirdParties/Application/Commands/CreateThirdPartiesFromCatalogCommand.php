<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

final class CreateThirdPartiesFromCatalogCommand
{
    /**
     * @param  list<mixed>  $thirdParties  terceros en el formato de la API (snake_case,
     *                                     catálogos por código), cada uno con su `ref` opcional
     * @param  bool  $atomic  true: si uno es inválido no se crea ninguno (API).
     *                        false: se crean los válidos y se reportan los demás (importación).
     */
    public function __construct(
        public readonly array $thirdParties,
        public readonly string $actorUuid,
        public readonly CreationSource $creationSource,
        public readonly bool $atomic = true,
    ) {}
}
