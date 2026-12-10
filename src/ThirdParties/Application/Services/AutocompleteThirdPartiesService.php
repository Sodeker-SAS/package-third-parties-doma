<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\Support\Search\SearchRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;

/**
 * Buscador de terceros de los formularios (autocompletar), con el filtro
 * opcional `thirdPartyTypeCode`: solo los terceros que tienen ese tipo.
 */
final class AutocompleteThirdPartiesService
{
    public function __construct(
        private SearchRepositoryInterface $search,
        private ThirdPartyTypesLinksRepositoryInterface $typeLinks,
    ) {}

    /**
     * @param  list<string>  $fields
     * @param  list<string>  $selectFields
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function execute(string $query, array $fields, int $limit, array $filters, array $selectFields): array
    {
        // Filtros de la interfaz que no son de búsqueda (p. ej. terceros ya elegidos).
        unset($filters['disabled_ids']);

        $typeCode = $filters['thirdPartyTypeCode'] ?? null;
        unset($filters['thirdPartyTypeCode']);
        if (is_string($typeCode) && $typeCode !== '') {
            $filters['id'] = $this->typeLinks->thirdPartyIdsWithTypeCode($typeCode);
        }

        return $this->search->search(query: $query, fields: $fields, limit: $limit, filters: $filters, selectFields: $selectFields);
    }
}
