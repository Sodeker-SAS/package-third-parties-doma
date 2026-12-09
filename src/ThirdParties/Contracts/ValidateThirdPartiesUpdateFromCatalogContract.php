<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Valida la actualización de un lote de terceros existentes, por códigos de
 * catálogo, sin guardar. Es lo que responde POST third-parties/update/validate en
 * `data`, y lo que usan las apps en local.
 */
interface ValidateThirdPartiesUpdateFromCatalogContract
{
    /**
     * @param  list<mixed>  $thirdParties  terceros con su `identification_number`, los campos que cambian y `ref` opcional
     * @return array{valid: bool, results: list<array<string, mixed>>}
     */
    public function execute(array $thirdParties): array;
}
