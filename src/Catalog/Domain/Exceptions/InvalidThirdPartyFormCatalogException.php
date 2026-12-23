<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\Exceptions;

/** El catálogo de formularios está mal declarado: es un error de configuración, no del usuario. */
final class InvalidThirdPartyFormCatalogException extends \DomainException
{
    public static function notABaseType(string $formCode, string $typeCode): self
    {
        return new self("El formulario {$formCode} declara en base_types el tipo {$typeCode}, que no es un tipo base.");
    }

    public static function withoutModule(string $formCode): self
    {
        return new self("El formulario {$formCode} declara base_types sin el módulo que lo guarda (module).");
    }

    public static function typeTaken(string $typeCode, string $formCode, string $otherForm): self
    {
        return new self("El tipo base {$typeCode} ya nace ligado al formulario {$otherForm}: {$formCode} no lo puede declarar.");
    }
}
