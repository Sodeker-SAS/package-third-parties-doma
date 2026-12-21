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

    public function searchActive(string $term, int $limit, ?array $typeCodes = null): array
    {
        $term = trim($term);
        if ($term === '' || $typeCodes === []) {
            return [];
        }

        return $this->query()
            ->when($typeCodes !== null, static fn (Builder $query) => $query->whereExists(
                static fn (Builder $sub) => $sub->selectRaw('1')
                    ->from('shd_third_party_type_links as tpl')
                    ->join('shd_third_party_types as tpt', 'tpt.id', '=', 'tpl.third_party_type_id')
                    ->whereColumn('tpl.third_party_id', 'shd_third_parties.id')
                    ->whereNull('tpl.deleted_at')
                    ->whereNull('tpt.deleted_at')
                    ->whereIn(DB::raw('UPPER(tpt.code)'), $typeCodes),
            ))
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

    public function idsWithTypes(array $ids, array $typeCodes): array
    {
        if ($ids === [] || $typeCodes === []) {
            return [];
        }

        return DB::connection($this->connection)->table('shd_third_party_type_links as tpl')
            ->join('shd_third_party_types as tpt', 'tpt.id', '=', 'tpl.third_party_type_id')
            ->join('shd_third_parties as tp', 'tp.id', '=', 'tpl.third_party_id')
            ->whereIn('tpl.third_party_id', $ids)
            ->whereNull('tpl.deleted_at')
            ->whereNull('tpt.deleted_at')
            ->whereNull('tp.deleted_at')
            ->whereIn(DB::raw('UPPER(tpt.code)'), $typeCodes)
            ->distinct()
            ->pluck('tpl.third_party_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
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
