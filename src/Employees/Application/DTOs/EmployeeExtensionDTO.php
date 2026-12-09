<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\DTOs;

/** Extensión Empleado lista para el formulario (`toFormState`) y la ficha (`toArray`). */
final readonly class EmployeeExtensionDTO
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string|null>  $labels
     * @param  array<string, array<string, mixed>|null>  $selected  Opción guardada de cada autocompletar
     * @param  list<array<string, mixed>>  $familyMembers
     */
    public function __construct(
        public int $id,
        public string $uuid,
        public int $thirdPartyId,
        public string $status,
        public array $data,
        public array $labels,
        public array $familyMembers,
        public array $selected = [],
    ) {}

    /** @return array<string, mixed> */
    public function toFormState(): array
    {
        return array_map(static fn ($value) => $value ?? '', $this->data) + [
            'uuid' => $this->uuid,
            'familyMembers' => $this->familyMembers,
            'labels' => $this->labels,
            'selected' => $this->selected,
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'thirdPartyId' => $this->thirdPartyId,
            'status' => $this->status,
            'data' => $this->data,
            'labels' => $this->labels,
            'familyMembers' => $this->familyMembers,
        ];
    }
}
