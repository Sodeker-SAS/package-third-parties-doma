<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Crea un lote de terceros por códigos de catálogo, todo o nada: si uno es
 * inválido no se crea ninguno. Los que ya existen quedan como `existing`, sin
 * crear otro. Es lo que hace POST third-parties/store, y lo que usan las apps en
 * local (SAT, eConnect…) en lugar de llamar al API de Suite.
 *
 * Con `CreationSource::Importado` un tercero puede llegar sin tipos: se crea sin
 * tipo con los obligatorios base. Si trae tipos, se exigen los obligatorios de sus
 * formularios, igual que en el API. También puede traer su estado (`status`: 1
 * activo, 0 inactivo). Con cualquier otro origen exige al menos un tipo y nace activo.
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
