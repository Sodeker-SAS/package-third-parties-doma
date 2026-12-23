<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

/**
 * Módulo extensión y formulario con que nace cada tipo base: los que declara cada
 * formulario de extensión con `module` y `base_types`, el del paquete (Colaborador:
 * EMPLEADO → Colaboradores) y los de las apps (`doma-third-parties.app_forms`).
 *
 * Lo usa Suite: su seeder liga cada tipo base a su módulo y a su formulario en todas las
 * empresas, y Tipos Tercero no deja que Sódeker se los quite. La lista de tipos base es
 * de Suite: el seeder valida que cada código de `base_types` esté en ella.
 */
interface ResolveBaseThirdPartyTypeExtensionsContract
{
    /**
     * Lanza `InvalidThirdPartyFormCatalogException` si un formulario declara `base_types` sin
     * `module`, o un tipo que ya nace ligado a otra extensión.
     *
     * @return array<string, array{module: string, form: string}> código del tipo base → su extensión
     */
    public function all(): array;

    /** @return array{module: string, form: string}|null la extensión del tipo base; null si no tiene */
    public function forCode(string $code): ?array;
}
