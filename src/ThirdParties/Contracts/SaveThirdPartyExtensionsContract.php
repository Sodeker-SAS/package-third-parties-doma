<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Guarda las extensiones de un tercero después de su base, en la misma
 * transacción: despacha cada bloque `extensions.<formCode>` al módulo que lo
 * maneja, solo si ese formulario aplica al tercero (sus tipos lo piden y la
 * empresa lo tiene habilitado).
 */
interface SaveThirdPartyExtensionsContract
{
    /**
     * @param  array<string, array<string, mixed>>  $extensions  código del formulario → datos
     * @param  list<int>  $thirdPartyTypeIds
     */
    public function save(int $thirdPartyId, array $thirdPartyTypeIds, array $extensions, string $actorUuid, ?int $actorUserId): void;
}
