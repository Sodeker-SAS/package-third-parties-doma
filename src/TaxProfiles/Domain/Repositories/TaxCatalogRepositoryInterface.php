<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Repositories;

/** Catálogos tributarios de la empresa que el perfil necesita. */
interface TaxCatalogRepositoryInterface
{
    /** @return list<array{id: int, code: string, description: string, category: ?string}> responsabilidades activas */
    public function taxRegimeTypes(): array;

    /** @return list<array{0: int, 1: int}> pares de responsabilidades incompatibles */
    public function incompatibilities(): array;

    /** Id de una responsabilidad por código; acepta `0-xx` y `O-xx`. */
    public function taxRegimeTypeIdByCode(string $code): ?int;

    /** @param list<string> $codes @return array<string, string> código → descripción */
    public function ciiuDescriptions(array $codes): array;

    /** @return list<array{code: string, description: string, label: string}> */
    public function searchCiiu(string $term, int $limit = 30): array;

    public function hasCiiuCatalog(): bool;

    /**
     * Descripciones de un catálogo de la empresa por id: `taxpayer_types`,
     * `legislation_types`, `countries` o `cities`.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function descriptions(string $catalog, array $ids): array;
}
