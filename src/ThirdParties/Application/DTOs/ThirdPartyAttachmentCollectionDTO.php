<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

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
