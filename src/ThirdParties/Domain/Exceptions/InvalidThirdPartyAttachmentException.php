<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Exceptions;

use DomainException;

/** El adjunto no se puede guardar con los datos recibidos. */
final class InvalidThirdPartyAttachmentException extends DomainException
{
    public static function unknownDocumentType(): self
    {
        return new self('El tipo de documento no existe en el catálogo de los formularios de la empresa.');
    }

    public static function expiresBeforeIssued(): self
    {
        return new self('La fecha de vencimiento no puede ser anterior a la de expedición.');
    }
}
