<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Support\Catalog;

/**
 * Códigos de los registros «Sin Asignar» que Suite siembra en las maestras (`0`, con id 0, y
 * `00`). Existen para que las filas importadas sin dato tengan a qué apuntar, pero nunca se
 * listan: ni en selectores, ni en filtros, ni en listados. Las búsquedas exactas por código sí
 * los resuelven.
 */
final class UnassignedCatalogCode
{
    /** @var list<string> */
    public const VALUES = ['0', '00'];
}
