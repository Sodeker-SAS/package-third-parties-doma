<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyOptionRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ReservedThirdPartyIdentification;

/** Terceros como opciones de un autocompletar, leídos de `shd_third_parties`. */
final class QueryThirdPartyOptionRepository implements ThirdPartyOptionRepositoryInterface
{
    private const ACTIVE_STATUS = '1';

    public function __construct(private string $connection) {}

    public function searchActive(string $term, int $limit): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        return $this->query()
            ->where('status', self::ACTIVE_STATUS)
            ->where('id', '>', 0)
            ->whereNotIn('identification_number', ReservedThirdPartyIdentification::VALUES)
            ->where(static fn (Builder $query) => $query
                ->where('identification_number', 'like', $term.'%')
                ->orWhereRaw('LOWER(full_name) LIKE ?', ['%'.mb_strtolower($term).'%']))
            ->orderBy('full_name')
            ->limit($limit)
            ->get(['id', 'full_name', 'identification_number'])
            ->map(fn (object $row): array => $this->toOption($row))
            ->all();
    }

    public function findByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn ($id): bool => (int) $id > 0)));
        if ($ids === []) {
            return [];
        }

        return $this->query()
            ->whereIn('id', $ids)
            ->get(['id', 'full_name', 'identification_number'])
            ->mapWithKeys(fn (object $row): array => [(int) $row->id => $this->toOption($row)])
            ->all();
    }

    private function query(): Builder
    {
        return DB::connection($this->connection)->table('shd_third_parties')->whereNull('deleted_at');
    }

    /** @return array{id: int, name: string, identification: string} */
    private function toOption(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'name' => trim((string) $row->full_name),
            'identification' => trim((string) $row->identification_number),
        ];
    }
}
