<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

/**
 * Resultado de validar la actualización de UN tercero existente.
 *
 * `changes` son los campos que cambian (forma resuelta, con ids) con su valor
 * anterior y el nuevo; `desired` es el tercero resuelto con esos cambios ya
 * aplicados y `current`, el tercero guardado que se validó. Si hay errores no
 * hay cambios, datos deseados ni tercero.
 */
final class ThirdPartyUpdateValidation
{
    /**
     * @param  list<string>  $errors
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     * @param  array<string, mixed>  $desired
     */
    public function __construct(
        public readonly array $errors = [],
        public readonly array $changes = [],
        public readonly array $desired = [],
        public readonly ?ThirdPartyCatalogSnapshot $current = null,
    ) {}

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    public function hasChanges(): bool
    {
        return $this->changes !== [];
    }
}
