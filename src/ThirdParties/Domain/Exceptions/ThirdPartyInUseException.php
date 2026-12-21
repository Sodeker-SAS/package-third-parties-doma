<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Exceptions;

use DomainException;

/** El tercero ya se usa en otros registros de la empresa: no se elimina. */
final class ThirdPartyInUseException extends DomainException
{
    public static function cannotDelete(): self
    {
        return new self('No se puede eliminar porque ya tiene documentos, saldos u otra información asociada. Si ya no lo necesita, inactívelo.');
    }
}
