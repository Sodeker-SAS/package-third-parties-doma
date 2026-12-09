<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyUpdateValidation;

/**
 * Resultado de un tercero dentro de un lote (validar, crear o actualizar).
 *
 * `ref` es el identificador que eligió quien llama (el detalle de un comprobante,
 * la fila de un Excel…) y se devuelve tal cual para relacionar el resultado con
 * su origen.
 */
final class ThirdPartyBatchItemResult
{
    /** Pasó la validación (al crear en modo atómico: no se creó porque otro del lote falló). */
    public const VALID = 'valid';

    /** Ya había un tercero vigente con ese número: no se crea otro, se usa ese. */
    public const EXISTING = 'existing';

    /** No pasó la validación: ver `errors`. */
    public const INVALID = 'invalid';

    /** Se creó. */
    public const CREATED = 'created';

    /** Actualización: lo enviado no cambia nada del tercero. */
    public const UNCHANGED = 'unchanged';

    /** Actualización: pasó la validación y tiene cambios (al actualizar en modo atómico: no se aplicaron porque otro del lote falló). */
    public const CHANGED = 'changed';

    /** Actualización: se guardaron sus cambios. */
    public const UPDATED = 'updated';

    /** Campo resuelto => campo de la API, para reportar qué cambia. */
    private const API_FIELDS = [
        'country_id' => 'country',
        'region_id' => 'region',
        'city_id' => 'city',
        'issuance_city_id' => 'issuance_city',
        'legislation_type_id' => 'legislation_type',
        'tax_regime_type_id' => 'tax_regime_types',
    ];

    /**
     * @param  list<string>  $errors
     * @param  array<string, mixed>|null  $prepared  datos listos para crear (uso interno, no sale por HTTP)
     * @param  ThirdPartyUpdateValidation|null  $update  actualización validada (uso interno; por HTTP solo salen los nombres de los campos que cambian)
     */
    public function __construct(
        public readonly string $ref,
        public readonly ?string $identificationNumber,
        public readonly string $status,
        public readonly array $errors = [],
        public readonly ?string $searchName = null,
        public readonly ?array $prepared = null,
        public readonly ?ThirdPartyUpdateValidation $update = null,
    ) {}

    public function withStatus(string $status, ?string $searchName = null): self
    {
        return new self($this->ref, $this->identificationNumber, $status, [], $searchName ?? $this->searchName, $this->prepared, $this->update);
    }

    public function withError(string $error): self
    {
        return new self($this->ref, $this->identificationNumber, self::INVALID, [...$this->errors, $error], null, null);
    }

    public function isInvalid(): bool
    {
        return $this->status === self::INVALID;
    }

    /**
     * Lo que sale por la API: códigos y nombres, nunca ids. Las actualizaciones
     * agregan `changes`, los campos de la API que cambian.
     *
     * @return array{ref: string, identification_number: string|null, status: string, valid: bool, errors: list<string>, search_name: string|null, changes?: list<string>}
     */
    public function toArray(): array
    {
        $array = [
            'ref' => $this->ref,
            'identification_number' => $this->identificationNumber,
            'status' => $this->status,
            'valid' => ! $this->isInvalid(),
            'errors' => $this->errors,
            'search_name' => $this->searchName,
        ];

        if ($this->update !== null) {
            $array['changes'] = array_map(
                static fn (string $field): string => self::API_FIELDS[$field] ?? $field,
                array_keys($this->update->changes),
            );
        }

        return $array;
    }
}
