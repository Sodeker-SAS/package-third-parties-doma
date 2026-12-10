<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Punto de extensión: datos de pantalla de una extensión del tercero (p. ej.
 * `employees`) para el formulario y la ficha de Terceros. Cada extensión lo
 * implementa y lo registra con `tag()`; Terceros lo consume con `tagged()` y
 * solo para los formularios que aplican a la empresa.
 */
interface ThirdPartyExtensionViewContract
{
    /** Código del formulario en el catálogo. */
    public function formCode(): string;

    /** @return array<string, mixed> catálogos de la pestaña */
    public function options(): array;

    /**
     * Datos guardados de la extensión del tercero: forma del formulario o de la
     * ficha. `null` si el tercero no la tiene.
     *
     * @return array<string, mixed>|null
     */
    public function state(int $thirdPartyId, bool $forForm): ?array;
}
