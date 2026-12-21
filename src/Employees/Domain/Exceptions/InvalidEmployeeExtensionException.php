<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\Exceptions;

/** La extensión Empleado no se puede guardar: faltan datos o una entidad no es del tipo que pide. */
final class InvalidEmployeeExtensionException extends \DomainException
{
    /** @var list<string> */
    private array $missingFields = [];

    /** @var array<string, string> campo => mensaje */
    private array $fieldMessages = [];

    /** @param list<string> $fields */
    public static function missing(array $fields): self
    {
        $exception = new self('Faltan datos obligatorios del empleado: '.implode(', ', $fields).'.');
        $exception->missingFields = array_values($fields);
        $exception->fieldMessages = array_fill_keys($exception->missingFields, 'Campo obligatorio.');

        return $exception;
    }

    /**
     * Entidades (banco, EPS, ARL…) cuyo tercero no tiene el tipo que pide el campo.
     *
     * @param  array<string, string>  $messages  campo => mensaje
     */
    public static function wrongEntityType(array $messages): self
    {
        $exception = new self('Hay entidades que no corresponden a su tipo tercero.');
        $exception->fieldMessages = $messages;

        return $exception;
    }

    /** @return list<string> */
    public function missingFields(): array
    {
        return $this->missingFields;
    }

    /**
     * Mensaje de cada campo con error, para mostrarlo junto al campo.
     *
     * @return array<string, string>
     */
    public function fieldMessages(): array
    {
        return $this->fieldMessages;
    }
}
