<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;

final class ThirdPartyCollectionDTO
{
    /**
     * @param  ThirdPartyDTO[]  $items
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
     * @param  ThirdParty[]  $entities  Array de entidades ThirdParty del dominio
     * @param  int  $total  Total de registros
     * @param  int  $page  Página actual
     * @param  int  $perPage  Elementos por página
     */
    public static function fromDomain(array $entities, int $total, int $page = 1, int $perPage = 15): self
    {
        $items = array_map(
            fn (ThirdParty $entity) => ThirdPartyDTO::fromDomain($entity),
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
    public function toArrayIndex(): array
    {
        return [
            'data' => array_map(
                function (ThirdPartyDTO $dto) {

                    // Nombre calculado
                    $name = '';
                    if ($dto->companyName && trim($dto->companyName) != '') {
                        $name = $dto->companyName;
                    } elseif ($dto->fullName && trim($dto->fullName) != '') {
                        $name = $dto->fullName;
                    }

                    // Contacto concatenado
                    $contact = trim(($dto->phoneCode ? $dto->phoneCode.' ' : '').$dto->phoneNumber);

                    return [
                        'id' => $dto->id,
                        'uuid' => $dto->uuid,
                        'identificationNumber' => $dto->identificationNumber,

                        // Campo real ya calculado
                        'name' => $name,
                        'contact' => $contact,
                        'searchName' => mb_strtolower($name),

                        'fullName' => $dto->fullName,
                        'companyName' => $dto->companyName,
                        'phoneCode' => $dto->phoneCode,
                        'phoneNumber' => $dto->phoneNumber,
                        'status' => $dto->status,
                        'fullIdentificationNumberAndFullName' => $dto->identificationNumber.' - '.$dto->fullName,
                    ];
                },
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
