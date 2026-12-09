<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\ValueObjects;

/**
 * Clase de formulario de terceros: `core` aplica a todo tercero; `shared` y
 * `extension` solo cuando alguno de sus tipos los pide.
 */
enum ThirdPartyFormKind: string
{
    case Core = 'core';
    case Shared = 'shared';
    case Extension = 'extension';
}
