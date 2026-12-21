<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Valida un lote de terceros nuevos, por códigos de catálogo, sin crear ninguno.
 * Es lo que responde POST third-parties/store/validate en `data`, y lo que usan
 * las apps en local antes de guardar un documento.
 *
 * Con `CreationSource::Importado` el tercero puede no traer tipos: valida los
 * obligatorios base y, si trae tipos, los de sus formularios; también acepta su
 * estado (`status`: 1 activo, 0 inactivo). Con cualquier otro origen exige al menos
 * un tipo.
 */
interface ValidateThirdPartiesFromCatalogContract
{
    /**
     * @param  list<mixed>  $thirdParties  terceros en snake_case, catálogos por código y `ref` opcional
     * @return array{valid: bool, results: list<array<string, mixed>>}
     */
    public function execute(array $thirdParties, CreationSource $creationSource = CreationSource::Api): array;
}
