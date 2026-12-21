<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Cuáles de unos terceros tienen al menos uno de unos tipos tercero, por código.
 *
 * Sirve para validar en el servidor lo que eligió un campo que solo lista terceros de
 * un tipo (por ejemplo, la EPS de un colaborador debe ser un tercero de tipo `EPS`).
 *
 * @see README.md en este directorio
 */
interface FilterThirdPartiesByTypeContract
{
    /**
     * @param  list<int>  $thirdPartyIds
     * @param  list<string>  $typeCodes  códigos de tipo tercero, sin importar mayúsculas
     * @return list<int> los ids que tienen alguno de esos tipos (vacío si no se pidió ningún tipo)
     */
    public function idsWithTypes(array $thirdPartyIds, array $typeCodes): array;
}
