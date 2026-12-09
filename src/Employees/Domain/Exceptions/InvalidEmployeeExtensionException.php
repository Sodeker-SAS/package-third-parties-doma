<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\Exceptions;

/** La extensión Empleado no cumple lo que exige el catálogo o la tabla. */
final class InvalidEmployeeExtensionException extends \DomainException
{
    /** @var list<string> */
    private array $missingFields = [];

    /** @param list<string> $fields */
    public static function missing(array $fields): self
    {
        $exception = new self('Faltan datos obligatorios del empleado: '.implode(', ', $fields).'.');
        $exception->missingFields = array_values($fields);

        return $exception;
    }

    /** @return list<string> */
    public function missingFields(): array
    {
        return $this->missingFields;
    }
}
