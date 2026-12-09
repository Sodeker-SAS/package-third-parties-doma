<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Actualiza un lote de terceros existentes por códigos de catálogo, todo o nada.
 * Los que no cambian quedan como `unchanged`. Lo tributario que cambia queda en
 * una versión nueva del perfil tributario, vigente desde hoy. Es lo que hace
 * POST third-parties/update, y lo que usan las apps en local.
 */
interface UpdateThirdPartiesFromCatalogContract
{
    /**
     * @param  list<mixed>  $thirdParties  terceros con su `identification_number`, los campos que cambian y `ref` opcional
     * @param  string  $actorUuid  uuid del usuario que actualiza (updated_by)
     * @return array{success: bool, updated: int, unchanged: int, errors: list<string>, results: list<array<string, mixed>>}
     */
    public function execute(array $thirdParties, string $actorUuid): array;
}
