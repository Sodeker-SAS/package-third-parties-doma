<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Crea un lote de terceros por códigos de catálogo, todo o nada: si uno es
 * inválido no se crea ninguno. Los que ya existen quedan como `existing`, sin
 * crear otro. Es lo que hace POST third-parties/store, y lo que usan las apps en
 * local (SAT, eConnect…) en lugar de llamar al API de Suite.
 */
interface CreateThirdPartiesFromCatalogContract
{
    /**
     * @param  list<mixed>  $thirdParties  terceros en snake_case, catálogos por código y `ref` opcional
     * @param  string  $actorUuid  uuid del usuario que crea (created_by)
     * @return array{success: bool, created: int, existing: int, errors: list<string>, results: list<array<string, mixed>>}
     */
    public function execute(array $thirdParties, string $actorUuid, CreationSource $creationSource = CreationSource::Api): array;
}
