<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\Support\Search\SearchRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;

/**
 * Sugerencias para el número de identificación que se digita al crear un
 * tercero: los terceros que ya existen con un número que lo contiene. Elegir
 * uno llena el formulario con sus datos en lugar de crear otro.
 */
final class SuggestThirdPartiesByIdentificationService
{
    /** Desde cuántos caracteres se busca. */
    public const MIN_CHARS = 3;

    private const LIMIT = 8;

    public function __construct(
        private SearchRepositoryInterface $search,
        private ThirdPartyTypesLinksRepositoryInterface $typeLinks,
    ) {}

    /**
     * @return list<array{id: int, uuid: string, fullName: string, searchName: string, identificationNumber: string, status: string, types: list<string>}>
     */
    public function execute(string $identificationNumber): array
    {
        $term = trim($identificationNumber);
        if (mb_strlen($term) < self::MIN_CHARS) {
            return [];
        }

        $rows = $this->search->search(
            query: $term,
            fields: ['identification_number'],
            limit: self::LIMIT,
            selectFields: ['full_name', 'search_name', 'identification_number', 'status'],
        )['data'] ?? [];

        $types = $this->typeLinks->typeDescriptionsByThirdParty(array_map(
            static fn (array $row): int => (int) $row['id'],
            $rows,
        ));

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'uuid' => (string) $row['uuid'],
            'fullName' => (string) ($row['full_name'] ?? ''),
            'searchName' => (string) ($row['search_name'] ?? ''),
            'identificationNumber' => (string) ($row['identification_number'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'types' => $types[(int) $row['id']] ?? [],
        ], $rows);
    }
}
