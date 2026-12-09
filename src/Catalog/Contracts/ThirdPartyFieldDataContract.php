<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

/**
 * Punto de extensión: confirma si la empresa en uso tiene los datos que pide un
 * campo del catálogo (`requires_data` en resources/forms). Lo implementa el
 * módulo dueño del dato y lo registra con `tag(..., ThirdPartyFieldDataContract::class)`.
 * Sin implementación para una clave, el campo no está disponible.
 */
interface ThirdPartyFieldDataContract
{
    /** Clave que usan los campos en `requires_data` (p. ej. `activeCostCenters`). */
    public function key(): string;

    public function exists(): bool;
}
