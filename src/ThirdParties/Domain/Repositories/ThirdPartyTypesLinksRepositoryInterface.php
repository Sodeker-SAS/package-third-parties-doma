<?php

declare(strict_types=1);
// Es el contrato que describe qué operaciones de persistencia necesita el dominio sobre los ThirdPartyTypesLink.

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyTypesLink;

interface ThirdPartyTypesLinksRepositoryInterface // Es el contrato que describe qué operaciones de persistencia necesita el dominio sobre los ThirdPartyTypesLinks.
{
    public function save(ThirdPartyTypesLink $thirdPartyTypesLink): ThirdPartyTypesLink; // Persiste la entidad create.

    public function update(array $payload): void; // Actualiza la entidad (update) pasando un array con thirdPartyId, thirdPartyTypesId y actorId.

    /**
     * Tipos vigentes del tercero, activos o no.
     *
     * @return list<int>
     */
    public function typeIdsOf(int $thirdPartyId): array;

    /**
     * Terceros con un tipo vigente de código `$typeCode` (filtro de los buscadores).
     *
     * @return list<int>
     */
    public function thirdPartyIdsWithTypeCode(string $typeCode): array;

    /**
     * Descripciones de los tipos vigentes de cada tercero, en una sola consulta
     * (sugerencias del formulario).
     *
     * @param  list<int>  $thirdPartyIds
     * @return array<int, list<string>>
     */
    public function typeDescriptionsByThirdParty(array $thirdPartyIds): array;
}
