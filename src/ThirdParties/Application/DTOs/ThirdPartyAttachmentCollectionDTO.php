<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;

final class ThirdPartyAttachmentCollectionDTO
{
    /**
     * @param  ThirdPartyAttachmentDTO[]  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {}

    /**
     * Crea un DTO de colección a partir de un array de entidades del dominio
     *
     * @param  ThirdPartyAttachment[]  $entities  Array de entidades ThirdPartyAttachment del dominio
     * @param  int  $total  Total de registros
     * @param  int  $page  Página actual
     * @param  int  $perPage  Elementos por página
     */
    public static function fromDomain(array $entities, int $total, int $page = 1, int $perPage = 15): self
    {
        $items = array_map(
            fn (ThirdPartyAttachment $entity) => ThirdPartyAttachmentDTO::fromDomain($entity),
            $entities
        );

        return new self(
            items: $items,
            total: $total,
            page: $page,
            perPage: $perPage,
        );
    }

    /**
     * Convierte el DTO a un array para serialización JSON para el index
     */
    public function toArray(): array
    {
        return [
            'data' => array_map(
                fn (ThirdPartyAttachmentDTO $dto) => $dto->toArray(),
                $this->items
            ),
            'meta' => [
                'total' => $this->total,
                'page' => $this->page,
                'per_page' => $this->perPage,
                'last_page' => (int) ceil($this->total / $this->perPage),
            ],
        ];
    }
}
