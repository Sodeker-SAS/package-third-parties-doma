<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

/**
 * Un tercero guardado, en las dos formas que necesita su actualización por API:
 *
 *  - `catalog`: como lo recibe la API (snake_case, catálogos por código), para
 *    validarlo con las mismas reglas de ResolveThirdPartyApiFormRulesService.
 *  - `resolved`: con ids, en la forma de PrepareThirdPartyFromCatalogService,
 *    para compararlo con lo que se quiere guardar. Sus correos traen además el
 *    `emailId` del correo maestro.
 */
final class ThirdPartyCatalogSnapshot
{
    /**
     * @param  array<string, mixed>  $catalog
     * @param  array<string, mixed>  $resolved
     */
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $identificationNumber,
        public readonly bool $active,
        public readonly array $catalog,
        public readonly array $resolved,
    ) {}
}
