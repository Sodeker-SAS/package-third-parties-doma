<?php

declare(strict_types=1);
// Archivo en el cual se ejecutan las operaciones de persistencia y recuperación de datos de la entidad LegislationType utilizando Eloquent ORM.

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Sodeker\ThirdParties\Support\Catalog\UnassignedCatalogCode;
use Sodeker\ThirdParties\Support\Search\BaseSearchRepository;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\LegislationType as LegislationTypeEntity;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\LegislationTypeStatus;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\LegislationType;

final class EloquentLegislationTypeRepository implements LegislationTypeRepositoryInterface
{
    private const API_FILTER_COLUMNS = ['id', 'uuid', 'code', 'description', 'status'];

    private const API_SORT_COLUMNS = ['id', 'code', 'description', 'status', 'created_at', 'updated_at'];

    private const DEFAULT_SORT_COLUMN = 'description';

    public static function sortableColumns(): array
    {
        return self::API_SORT_COLUMNS;
    }

    public function getAll(array $filters, ?string $sort = null): array
    {
        $q = LegislationType::query();
        BaseSearchRepository::applyPaginateColumnFilters($q, $filters, self::API_FILTER_COLUMNS);
        $this->applySort($q, $sort);
        $rows = $q->get();

        return ['data' => $rows->map(fn (LegislationType $m) => $this->toDomain($m))->all(), 'total' => $rows->count()];
    }

    public function paginate(array $filters, int $page, int $perPage, ?string $sort = null): array
    {
        $q = LegislationType::query();
        BaseSearchRepository::applyPaginateColumnFilters($q, $filters, self::API_FILTER_COLUMNS);
        $total = (clone $q)->count();
        $this->applySort($q, $sort);
        $rows = $q->forPage($page, $perPage)->get();

        return ['data' => $rows->map(fn (LegislationType $m) => $this->toDomain($m))->all(), 'total' => $total];
    }

    private function applySort($query, ?string $sort): void
    {
        $column = self::DEFAULT_SORT_COLUMN;
        $direction = 'asc';
        if ($sort !== null && $sort !== '') {
            $d = str_starts_with($sort, '-');
            $c = $d ? substr($sort, 1) : $sort;
            if (in_array($c, self::API_SORT_COLUMNS, true)) {
                $column = $c;
                $direction = $d ? 'desc' : 'asc';
            }
        }$query->orderBy($column, $direction);
        if ($column !== 'id') {
            $query->orderBy('id');
        }
    }

    public function findByCode(string $code): ?LegislationTypeEntity
    {
        $m = LegislationType::where('code', $code)->first();

        return $m ? $this->toDomain($m) : null;
    }

    public function findByNameOrCode(string $name): ?LegislationTypeEntity
    {
        $m = LegislationType::where('description', $name)
            ->orWhere('code', $name)
            ->first();

        return $m ? $this->toDomain($m) : null;
    }

    public function list(): array
    {
        $legislationTypes = LegislationType::whereNotIn('code', UnassignedCatalogCode::VALUES)->get()->map(fn ($m) => $this->toDomain($m))->all();

        return [
            'data' => $legislationTypes,
            'total' => count($legislationTypes),
        ];
    }

    private function toDomain(LegislationType $m): LegislationTypeEntity
    {
        // dd($m);
        return new LegislationTypeEntity(
            id: (int) $m->id,
            uuid: $m->uuid,
            code: $m->code,
            description: $m->description,
            status: LegislationTypeStatus::from($m->status),
            createdBy: (string) $m->created_by,
            updatedBy: (string) $m->updated_by,
            createdAt: new \DateTimeImmutable($m->created_at?->toAtomString() ?? 'now'),
            updatedAt: new \DateTimeImmutable($m->updated_at?->toAtomString() ?? 'now'),
            deletedAt: $m->deleted_at ? new \DateTimeImmutable($m->deleted_at->toAtomString()) : null
        );
    }
}
