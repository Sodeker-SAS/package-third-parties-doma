<?php

declare(strict_types=1);
// Es el contrato que describe qué operaciones de persistencia necesita el dominio sobre los LegislationType.

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\LegislationType;

interface LegislationTypeRepositoryInterface // Es el contrato que describe qué operaciones de persistencia necesita el dominio sobre los LegislationType.
{
    public function findByNameOrCode(string $name): ?LegislationType;

    public function findByCode(string $code): ?LegislationType;

    public function list(): array; // Lista todos los tipos legislación que hay.

    public function getAll(array $filters, ?string $sort = null): array;

    public function paginate(array $filters, int $page, int $perPage, ?string $sort = null): array;
}
