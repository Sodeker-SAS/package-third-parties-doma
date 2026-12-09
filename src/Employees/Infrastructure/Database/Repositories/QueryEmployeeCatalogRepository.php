<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeCatalogRepositoryInterface;

/**
 * Catálogos de la empresa que usa la extensión Empleado, leídos de su base. Una
 * tabla que no existe en la empresa (app sin contratar) es un catálogo vacío.
 */
final class QueryEmployeeCatalogRepository implements EmployeeCatalogRepositoryInterface
{
    private const ARL_LEVEL_KEY_PREFIX = 'arl_level_';

    private const COST_CENTERS_TABLE = 'sat_cost_centers';

    /** @var array<string, bool> */
    private array $tables = [];

    public function __construct(private string $connection) {}

    public function genders(): array
    {
        return $this->simple('irs_genders');
    }

    public function bloodTypes(): array
    {
        return $this->simple('irs_blood_types');
    }

    public function accountTypes(): array
    {
        return $this->simple('irs_account_types');
    }

    public function contributingTypes(): array
    {
        return $this->simple('irs_contributing_types');
    }

    public function arlLevels(): array
    {
        if (! $this->hasTable('irs_configurations')) {
            return [];
        }

        $levels = [];
        foreach (DB::connection($this->connection)->table('irs_configurations')
            ->whereNull('deleted_at')
            ->where('key', 'like', self::ARL_LEVEL_KEY_PREFIX.'%')
            ->get(['key', 'label', 'value']) as $row) {
            $level = (int) substr((string) $row->key, strlen(self::ARL_LEVEL_KEY_PREFIX));
            if ($level < 1) {
                continue;
            }
            $levels[$level] = ['id' => $level, 'description' => (string) ($row->label ?: "Nivel {$level}"), 'value' => $row->value !== null ? (string) $row->value : null];
        }
        ksort($levels);

        return array_values($levels);
    }

    public function hasActiveCostCenters(): bool
    {
        return $this->hasTable(self::COST_CENTERS_TABLE) && DB::connection($this->connection)->table(self::COST_CENTERS_TABLE)
            ->whereNull('deleted_at')
            ->where('status', '1')
            ->exists();
    }

    public function searchCostCenters(string $term, int $limit = 20): array
    {
        $term = trim($term);
        if ($term === '' || ! $this->hasTable(self::COST_CENTERS_TABLE)) {
            return [];
        }

        return DB::connection($this->connection)->table(self::COST_CENTERS_TABLE)
            ->whereNull('deleted_at')
            ->where('status', '1')
            ->where(static fn ($w) => $w
                ->where('full_code', 'like', $term.'%')
                ->orWhereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($term).'%']))
            ->orderBy('full_code_order')
            ->limit($limit)
            ->get(['full_code', 'name'])
            ->map(static fn (object $row): array => ['code' => trim((string) $row->full_code), 'name' => trim((string) $row->name)])
            ->all();
    }

    public function costCenterOption(?string $code): ?array
    {
        $code = trim((string) $code);
        if ($code === '') {
            return null;
        }
        $name = $this->hasTable(self::COST_CENTERS_TABLE)
            ? DB::connection($this->connection)->table(self::COST_CENTERS_TABLE)->whereNull('deleted_at')->where('full_code', $code)->value('name')
            : null;

        return ['code' => $code, 'name' => trim((string) ($name ?? ''))];
    }

    /** @return list<array{id: int, description: string}> */
    private function simple(string $table): array
    {
        if (! $this->hasTable($table)) {
            return [];
        }

        return DB::connection($this->connection)->table($table)
            ->whereNull('deleted_at')
            ->orderBy('description')
            ->get(['id', 'description'])
            ->map(static fn (object $row): array => ['id' => (int) $row->id, 'description' => (string) $row->description])
            ->all();
    }

    private function hasTable(string $table): bool
    {
        return $this->tables[$table] ??= DB::connection($this->connection)->getSchemaBuilder()->hasTable($table);
    }
}
