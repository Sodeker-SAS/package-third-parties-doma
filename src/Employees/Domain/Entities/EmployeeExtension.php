<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\Entities;

use Sodeker\ThirdParties\Employees\Domain\Exceptions\InvalidEmployeeExtensionException;
use Sodeker\ThirdParties\Employees\Domain\ValueObjects\EmployeeData;

/**
 * Extensión Empleado de un tercero: una por tercero. Fecha de nacimiento, género
 * y tipo de sangre siempre son obligatorios (columnas NOT NULL); lo demás, según
 * el catálogo del formulario `employees` y los tipos del tercero. No tiene
 * contratos: los crea solo el módulo Contratos de Iris.
 */
final class EmployeeExtension
{
    /** Campos que la tabla exige siempre. */
    public const ALWAYS_REQUIRED = ['birthDate', 'genderId', 'bloodTypeId'];

    public function __construct(
        public readonly ?int $id,
        public readonly string $uuid,
        public readonly int $thirdPartyId,
        private EmployeeData $data,
        private string $status,
    ) {}

    /** @param list<string> $requiredFields */
    public static function create(string $uuid, int $thirdPartyId, EmployeeData $data, array $requiredFields): self
    {
        self::assertComplete($data, $requiredFields);

        return new self(null, $uuid, $thirdPartyId, $data, '1');
    }

    /** @param list<string> $requiredFields */
    public function change(EmployeeData $data, array $requiredFields): void
    {
        self::assertComplete($data, $requiredFields);
        $this->data = $data;
    }

    public function data(): EmployeeData
    {
        return $this->data;
    }

    public function status(): string
    {
        return $this->status;
    }

    /** @param list<string> $requiredFields */
    private static function assertComplete(EmployeeData $data, array $requiredFields): void
    {
        $missing = [];
        foreach (array_unique([...self::ALWAYS_REQUIRED, ...$requiredFields]) as $field) {
            if (! property_exists($data, $field)) {
                continue;
            }
            $value = $data->valueOf($field);
            if ($value === null || $value === '') {
                $missing[] = $field;
            }
        }

        if ($missing !== []) {
            throw InvalidEmployeeExtensionException::missing($missing);
        }
    }
}
