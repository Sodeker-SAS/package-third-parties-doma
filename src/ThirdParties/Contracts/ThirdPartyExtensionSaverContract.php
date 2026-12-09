<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Punto de extensión: guarda los datos de un formulario de extensión del tercero
 * (p. ej. `employees`). Cada módulo de extensión del paquete lo implementa y lo
 * registra con `tag(...)`; `SaveThirdPartyExtensionsContract` despacha por código.
 */
interface ThirdPartyExtensionSaverContract
{
    /** Código del formulario en el catálogo. */
    public function formCode(): string;

    /**
     * @param  array<string, mixed>  $payload  bloque `extensions.<formCode>` del formulario
     * @param  list<string>  $requiredFields  obligatorios del tercero según sus tipos
     */
    public function save(int $thirdPartyId, array $payload, array $requiredFields, string $actorUuid, ?int $actorUserId): void;
}
