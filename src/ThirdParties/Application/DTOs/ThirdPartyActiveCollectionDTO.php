<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

final class ThirdPartyActiveCollectionDTO
{
    /**
     * @param  ThirdPartyActiveDTO[]  $items
     */
    public function __construct(
        public array $items,
    ) {}

    /**
     * Crea un DTO de colección a partir de un array de entidades del dominio
     *
     * @param  array<int, ThirdParty>  $entities
     */
    public static function fromDomain(array $entities): self
    {
        return new self(
            items: array_map(
                fn ($entity) => ThirdPartyActiveDTO::fromDomain($entity),
                $entities
            ),
        );
    }

    /**
     * Crea un DTO de colección a partir de un array de arrays (listado optimizado del repositorio).
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public static function fromArray(array $items): self
    {
        return new self(
            items: array_map(
                fn (array $item) => ThirdPartyActiveDTO::fromArray($item),
                $items
            ),
        );
    }

    public function toArray(): array
    {
        return [
            'data' => array_map(
                fn (ThirdPartyActiveDTO $dto) => [
                    'id' => $dto->id,
                    'uuid' => $dto->uuid,
                    'identification_number' => $dto->identification_number,
                    'full_name' => $dto->full_name,
                    'labelDescription' => $dto->labelDescription,
                ],
                $this->items
            ),
        ];
    }
}
