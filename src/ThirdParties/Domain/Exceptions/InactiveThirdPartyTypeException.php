<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Exceptions;

use DomainException;

/**
 * Se pidió asignar un tipo tercero inactivo a un tercero que no lo tenía. Los
 * terceros que ya lo tienen lo conservan.
 */
final class InactiveThirdPartyTypeException extends DomainException
{
    /** @param  list<string>  $descriptions */
    public static function cannotAssign(array $descriptions): self
    {
        $names = implode(', ', array_map(static fn (string $name): string => "«{$name}»", $descriptions));

        return new self(count($descriptions) === 1
            ? "El tipo tercero {$names} está inactivo: no se puede asignar."
            : "Los tipos tercero {$names} están inactivos: no se pueden asignar.");
    }
}
