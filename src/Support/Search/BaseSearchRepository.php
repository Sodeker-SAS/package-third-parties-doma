<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Support\Search;

use Illuminate\Database\Eloquent\Builder;

abstract class BaseSearchRepository
{
    private const PAGINATE_META_KEYS = ['search', 'page', 'per_page', 'include_change_history'];

    /**
     * Columnas identificadoras que siempre deben filtrarse por igualdad estricta
     * (nunca con LIKE/ILIKE). Aplica tanto a filtros directos como a la búsqueda
     * global `search=`, evitando que `id=5` traiga 15, 50, 51, etc.
     */
    private const EXACT_MATCH_COLUMNS = ['id', 'uuid'];

    /**
     * ¿La columna es un identificador y debe compararse por igualdad estricta?
     *
     * Además de `id` y `uuid` cubre TODA llave foránea (`*_id`): filtrar por
     * `third_party_id=588` con LIKE traía también 1588, 2588, 5884..., mezclando
     * registros de otros dueños. Se resuelve por convención de nombre para que
     * ninguna FK nueva reincida en el problema.
     */
    private static function isExactMatchColumn(string $column): bool
    {
        return in_array($column, self::EXACT_MATCH_COLUMNS, true)
            || str_ends_with($column, '_id');
    }

    abstract protected function model(): string;

    /**
     * Orden de los resultados de `search()`. Vacío = orden que devuelva la BD.
     * Las subclases lo sobreescriben cuando el autocomplete necesita
     * resultados deterministas.
     *
     * @return list<array{0: string, 1: string}>
     */
    protected function searchOrderColumns(): array
    {
        return [];
    }

    public function search(string $query, array $fields, int $limit, array $filters = [], array $selectFields = []): array
    {
        $modelClass = $this->model();

        $builder = $modelClass::query();
        $driver = $builder->getConnection()->getDriverName();

        foreach ($filters as $column => $value) {
            if (! is_string($column) || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
                continue;
            }
            if (is_array($value)) {
                $inValues = self::normalizeScalarListForWhereIn($value);
                if ($inValues === []) {
                    continue;
                }
                $builder->whereIn($column, $inValues);

                continue;
            }
            if ($value === null || $value === '') {
                continue;
            }
            $builder->where($column, $value);
        }

        if ($query !== '' && ! empty($fields)) {
            $builder->where(function ($q) use ($query, $fields, $driver) {
                self::applyInsensitiveLikeOrGroup($q, $query, $fields, $driver, '');
            });
        }

        $select = array_unique(
            array_merge(['id', 'uuid'], $selectFields)
        );

        foreach ($this->searchOrderColumns() as [$column, $direction]) {
            $builder->orderBy($column, $direction);
        }

        $results = $builder
            ->select($select)
            ->limit($limit)
            ->get();

        return [
            'data' => $results->toArray(),
            'total' => $results->count(),
        ];
    }

    /**
     * @param  list<string>  $allowedColumns
     * @param  bool  $matchAny  false (por defecto) exige que coincidan todas las
     *                          columnas filtradas (AND); true, que coincida al
     *                          menos una (OR)
     */
    public static function applyPaginateColumnFilters(
        Builder $query,
        array $filters,
        array $allowedColumns,
        string $tableQualifier = '',
        bool $matchAny = false,
    ): void {
        $driver = $query->getConnection()->getDriverName();
        $allowed = array_flip($allowedColumns);

        if ($matchAny) {
            // Las coincidencias por columna se aíslan en un grupo OR para no
            // afectar a otras condiciones ya aplicadas (p. ej. un ámbito) ni a
            // la búsqueda global, que sigue siendo una condición aparte.
            $query->where(function (Builder $group) use ($filters, $allowed, $tableQualifier, $driver): void {
                self::applyColumnFilters($group, $filters, $allowed, $tableQualifier, $driver, true);
            });
        } else {
            self::applyColumnFilters($query, $filters, $allowed, $tableQualifier, $driver, false);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            if ($term !== '') {
                $searchableColumns = array_values(array_filter(
                    $allowedColumns,
                    static fn (string $column): bool => ! self::isExactMatchColumn($column),
                ));

                if ($searchableColumns !== []) {
                    $query->where(function ($q) use ($term, $searchableColumns, $driver, $tableQualifier) {
                        self::applyInsensitiveLikeOrGroup($q, $term, $searchableColumns, $driver, $tableQualifier);
                    });
                }
            }
        }
    }

    /**
     * Recorre los filtros por columna y los aplica a la consulta.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, int>  $allowed  Mapa columna => posición (de array_flip)
     * @param  bool  $or  true encadena con OR; false, con AND
     */
    private static function applyColumnFilters(
        Builder $query,
        array $filters,
        array $allowed,
        string $tableQualifier,
        string $driver,
        bool $or,
    ): void {
        foreach ($filters as $column => $value) {
            if (! is_string($column) || ! isset($allowed[$column])) {
                continue;
            }
            if (in_array($column, self::PAGINATE_META_KEYS, true)) {
                continue;
            }
            if (is_array($value)) {
                $inValues = self::normalizeScalarListForWhereIn($value);
                if ($inValues === []) {
                    continue;
                }
                $qualified = self::qualifyColumn($query, $column, $tableQualifier);
                $or
                    ? $query->orWhereIn($qualified, $inValues)
                    : $query->whereIn($qualified, $inValues);

                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            $qualified = self::qualifyColumn($query, $column, $tableQualifier);

            // Identificadores (id / uuid / *_id) siempre van por igualdad estricta,
            // nunca LIKE/ILIKE, para que filtrar por un único id retorne ese
            // registro y no todos los que comparten subcadena.
            if (self::isExactMatchColumn($column)) {
                $or
                    ? $query->orWhere($qualified, $value)
                    : $query->where($qualified, $value);

                continue;
            }

            self::applyInsensitiveLikeOnColumn($query, $qualified, (string) $value, $driver, $or);
        }
    }

    /**
     * @param  list<mixed>  $values
     * @return list<scalar>
     */
    private static function normalizeScalarListForWhereIn(array $values): array
    {
        return array_values(array_filter(
            $values,
            static fn ($v): bool => $v !== null && $v !== '',
        ));
    }

    private static function qualifyColumn(Builder $query, string $column, string $tableQualifier): string
    {
        if ($tableQualifier !== '') {
            return "{$tableQualifier}.{$column}";
        }

        return $query->qualifyColumn($column);
    }

    private static function applyInsensitiveLikeOnColumn(
        Builder $query,
        string $qualifiedColumn,
        string $value,
        string $driver,
        bool $or = false,
    ): void {
        $likePattern = '%'.$value.'%';

        if ($driver === 'pgsql') {
            $sql = "{$qualifiedColumn}::text ILIKE ?";
            $or
                ? $query->orWhereRaw($sql, [$likePattern])
                : $query->whereRaw($sql, [$likePattern]);

            return;
        }

        $castExpr = match ($driver) {
            'sqlite' => "CAST({$qualifiedColumn} AS TEXT)",
            default => "CAST({$qualifiedColumn} AS CHAR(255))",
        };
        $sql = "LOWER({$castExpr}) LIKE ?";
        $binding = mb_strtolower($likePattern, 'UTF-8');
        $or
            ? $query->orWhereRaw($sql, [$binding])
            : $query->whereRaw($sql, [$binding]);
    }

    /**
     * @param  list<string>  $columns
     */
    private static function applyInsensitiveLikeOrGroup(
        Builder $query,
        string $value,
        array $columns,
        string $driver,
        string $tableQualifier,
    ): void {
        $likePattern = '%'.trim($value).'%';
        $first = true;

        foreach ($columns as $column) {
            $qualified = $tableQualifier !== ''
                ? "{$tableQualifier}.{$column}"
                : $query->qualifyColumn($column);

            if ($driver === 'pgsql') {
                $sql = "{$qualified}::text ILIKE ?";
                if ($first) {
                    $query->whereRaw($sql, [$likePattern]);
                    $first = false;
                } else {
                    $query->orWhereRaw($sql, [$likePattern]);
                }

                continue;
            }

            $castExpr = match ($driver) {
                'sqlite' => "CAST({$qualified} AS TEXT)",
                default => "CAST({$qualified} AS CHAR(255))",
            };
            $sql = "LOWER({$castExpr}) LIKE ?";
            $binding = mb_strtolower($likePattern, 'UTF-8');
            if ($first) {
                $query->whereRaw($sql, [$binding]);
                $first = false;
            } else {
                $query->orWhereRaw($sql, [$binding]);
            }
        }
    }
}
