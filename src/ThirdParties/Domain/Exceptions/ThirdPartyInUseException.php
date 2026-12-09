<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Exceptions;

use DomainException;

/** El tercero ya se usa en otros registros de la empresa: no se elimina. */
final class ThirdPartyInUseException extends DomainException
{
    public static function cannotDelete(): self
    {
        return new self('El tercero ya se usa en otros registros y no se puede eliminar. Puede inactivarlo.');
    }
}
