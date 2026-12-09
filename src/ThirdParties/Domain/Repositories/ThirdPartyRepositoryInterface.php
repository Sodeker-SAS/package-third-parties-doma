<?php

declare(strict_types=1);
// Es el contrato que describe qué operaciones de persistencia necesita el dominio sobre los ThirdParty.

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;

interface ThirdPartyRepositoryInterface // Es el contrato que describe qué operaciones de persistencia necesita el dominio sobre los ThirdParty.
{
    public function findByUuid(string $uuid): ?ThirdParty; // Busca un ThirdParty por su uuid.

    public function findById(?int $id): ?ThirdParty; // Busca un ThirdParty por su id.

    public function findByIdentificationNumber(string $identificationNumber): ?ThirdParty; // Busca un ThirdParty por su número de identificación.

    public function findStatusesByIdentificationNumbers(array $identificationNumbers): array; // Busca el estado y el search_name de los terceros vigentes (sin borrar) con estos números, en una sola consulta. Los números que no existen no aparecen.

    public function list(): array; // Lista todos los tipos comprobantes que hay.

    public function listAllActive(): array; // Lista todos los terceros activos.

    public function save(ThirdParty $thirdParty): ThirdParty; // Persiste la entidad (create o update) y retorna la entidad con ID actualizado.

    public function update(ThirdParty $thirdParty): void; // Persiste la entidad (create o update).

    public function delete(int $id): void; // Elimina (o marca como eliminado) el ThirdParty identificado por id.

    public function paginate(array $filters, int $page, int $perPage): array; // Retorna una página con filtros aplicados.

    public function getAll(array $filters): array;

    public function search(string $query, array $fields, int $limit): array;

    public function identificationNumberExists(array $filtersToValidate): bool; // Valida si el número de identificación ya existe. Retorna true si existe, false si no existe.

    // Unificación de terceros
    public function unifyThirdParty(int $thirdPartyId, array $changeHistory, int $disableBadThirdParty): void; // Unifica un tercero con otro, dejando un historial de cambios en ambos terceros.

    // Refrescar terceros
    public function refresh(array $uuids): array; // Refresca los terceros por sus uuids.
}
