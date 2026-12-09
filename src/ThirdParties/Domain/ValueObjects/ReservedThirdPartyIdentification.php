<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

/**
 * Terceros marcadores que Suite siembra para la importación masiva: «SIN ASIGNAR»
 * (id 0, identificación «00») y el de la empresa sin configurar («0000000000»).
 * Las filas importadas los referencian cuando la columna viene vacía, así que no
 * se borran, pero nadie los elige a propósito: no se ofrecen en los buscadores.
 *
 * Se reconocen por la identificación, no por el nombre: «SIN CONFIGURAR» cambia
 * en cuanto alguien completa el módulo Empresa.
 */
final class ReservedThirdPartyIdentification
{
    /** @var list<string> */
    public const VALUES = ['00', '0000000000'];

    public static function isReserved(?string $identification): bool
    {
        return in_array(trim((string) $identification), self::VALUES, true);
    }
}
