<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\Support\Catalog\UnassignedCatalogCode;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxCatalogRepositoryInterface;

final class QueryTaxCatalogRepository implements TaxCatalogRepositoryInterface
{
    public function __construct(private string $connection) {}

    public function taxRegimeTypes(): array
    {
        return DB::connection($this->connection)->table('shd_tax_regime_types')
            ->whereNull('deleted_at')
            ->where('status', '1')
            ->whereNotIn('code', UnassignedCatalogCode::VALUES)
            ->orderBy('code')
            ->get(['id', 'code', 'description', 'category'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'description' => (string) $row->description,
                'category' => $row->category,
            ])
            ->all();
    }

    public function incompatibilities(): array
    {
        return DB::connection($this->connection)->table('shd_tax_regime_type_incompatibilities')
            ->whereNull('deleted_at')
            ->get(['tax_regime_type_id', 'incompatible_tax_regime_type_id'])
            ->map(static fn (object $row): array => [(int) $row->tax_regime_type_id, (int) $row->incompatible_tax_regime_type_id])
            ->all();
    }

    public function taxRegimeTypeIdByCode(string $code): ?int
    {
        // Solo el código de la DIAN, `O-xx` (letra O). El `0-xx` (cero) ya no existe en el catálogo:
        // únicamente el endpoint heredado /create lo traduce antes de llegar aquí.
        $code = strtoupper(trim($code));
        $id = DB::connection($this->connection)->table('shd_tax_regime_types')
            ->whereNull('deleted_at')
            ->whereRaw('UPPER(code) = ?', [$code])
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public function ciiuDescriptions(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        // Si el catálogo tiene más de una revisión de la CIIU, gana la más reciente.
        return DB::connection($this->connection)->table('shd_ciiu_activities')
            ->whereNull('deleted_at')
            ->whereIn('code', array_values(array_unique($codes)))
            ->orderBy('revision')
            ->pluck('description', 'code')
            ->map(static fn ($description): string => (string) $description)
            ->all();
    }

    public function searchCiiu(string $term, int $limit = 30): array
    {
        $term = trim($term);

        return DB::connection($this->connection)->table('shd_ciiu_activities')
            ->whereNull('deleted_at')
            ->where('status', '1')
            ->when($term !== '', static function ($query) use ($term): void {
                $query->where(static fn ($q) => $q->where('code', 'like', $term.'%')->orWhereRaw('LOWER(description) LIKE ?', ['%'.mb_strtolower($term).'%']));
            })
            ->orderBy('code')
            ->orderByDesc('revision')
            ->limit($limit)
            ->get(['code', 'description'])
            ->unique('code')
            ->map(static fn (object $row): array => ['code' => (string) $row->code, 'description' => (string) $row->description])
            ->values()
            ->all();
    }

    public function descriptions(string $catalog, array $ids): array
    {
        $table = [
            'taxpayer_types' => 'shd_taxpayer_types',
            'legislation_types' => 'shd_legislation_types',
            'countries' => 'shd_countries',
            'cities' => 'shd_cities',
        ][$catalog] ?? null;
        $ids = array_values(array_unique(array_filter($ids)));
        if ($table === null || $ids === []) {
            return [];
        }

        return DB::connection($this->connection)->table($table)
            ->whereIn('id', $ids)
            ->pluck('description', 'id')
            ->mapWithKeys(static fn ($description, $id): array => [(int) $id => (string) $description])
            ->all();
    }

    public function hasCiiuCatalog(): bool
    {
        return DB::connection($this->connection)->table('shd_ciiu_activities')->whereNull('deleted_at')->exists();
    }
}
