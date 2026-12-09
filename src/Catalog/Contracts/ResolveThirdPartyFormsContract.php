<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Contracts;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ResolvedThirdPartyFormsDTO;

/**
 * Formularios y campos obligatorios de un tercero según sus tipos: los
 * formularios `core` más los que piden sus tipos, y como obligatorios los que
 * exige cada tipo (unión). Sin tipos es un tercero base: solo los `core`, sin
 * obligatorios.
 */
interface ResolveThirdPartyFormsContract
{
    /** @param list<int|string> $typeIds */
    public function forTypes(array $typeIds): ResolvedThirdPartyFormsDTO;

    /**
     * Lo mismo, con los tipos por código (como llegan al API y a los lotes). Un
     * código que varios tipos comparten cuenta por todos; uno que no existe no suma.
     *
     * @param  list<mixed>  $typeCodes
     */
    public function forTypeCodes(array $typeCodes): ResolvedThirdPartyFormsDTO;
}
