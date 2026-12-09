<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Valida un lote de terceros nuevos, por códigos de catálogo, sin crear ninguno.
 * Es lo que responde POST third-parties/store/validate en `data`, y lo que usan
 * las apps en local antes de guardar un documento.
 */
interface ValidateThirdPartiesFromCatalogContract
{
    /**
     * @param  list<mixed>  $thirdParties  terceros en snake_case, catálogos por código y `ref` opcional
     * @return array{valid: bool, results: list<array<string, mixed>>}
     */
    public function execute(array $thirdParties): array;
}
