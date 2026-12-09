<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Exceptions;

use DomainException;

/**
 * El tercero no existe en la empresa. Cada app lo traduce a su respuesta de
 * «recurso no encontrado» (en Suite, el Handler global: 404 JSON o redirección).
 */
final class ThirdPartyNotFoundException extends DomainException
{
    public static function withUuid(string $uuid): self
    {
        return new self("ThirdParty with UUID {$uuid} not found");
    }
}
