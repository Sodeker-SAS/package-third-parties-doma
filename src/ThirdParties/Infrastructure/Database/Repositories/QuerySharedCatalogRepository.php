<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\Support\Catalog\UnassignedCatalogCode;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/** Lee los catálogos compartidos de la base de la empresa. */
final class QuerySharedCatalogRepository implements SharedCatalogRepositoryInterface
{
    public function __construct(private readonly string $connection) {}

    public function thirdPartyTypeIdByCode(string $code): ?int
    {
        return $this->id($this->table('shd_third_party_types')->where('code', $code));
    }

    public function inactiveThirdPartyTypes(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $inactive = [];
        foreach ($this->table('shd_third_party_types')
            ->whereIn('id', $ids)
            ->where('status', '<>', '1')
            ->orderBy('description')
            ->get(['id', 'description']) as $type) {
            $inactive[(int) $type->id] = (string) $type->description;
        }

        return $inactive;
    }

    public function identificationTypeIdByCode(string $code): ?int
    {
        return $this->id($this->table('shd_identification_types')->where('code', $code));
    }

    public function identificationTypeCodes(): array
    {
        return $this->table('shd_identification_types')
            ->pluck('code', 'id')
            ->mapWithKeys(static fn (mixed $code, mixed $id): array => [(int) $id => (string) $code])
            ->all();
    }

    public function countryIdByCode(string $code): ?int
    {
        return $this->id($this->table('shd_countries')->where('code', $code));
    }

    public function countryIdByName(string $name): ?int
    {
        return $this->id($this->table('shd_countries')->where('description', $name));
    }

    public function regionIdByCode(string $code): ?int
    {
        return $this->id($this->table('shd_regions')->where('code', $code));
    }

    public function regionIdByName(string $name): ?int
    {
        return $this->id($this->table('shd_regions')->where('description', $name));
    }

    public function cityIdByCode(string $code): ?int
    {
        return $this->id($this->table('shd_cities')->where('code', $code));
    }

    public function cityIdByNameOrCode(string $value): ?int
    {
        return $this->id($this->table('shd_cities')->where(static fn (Builder $q) => $q->where('description', $value)->orWhere('code', $value)));
    }

    public function taxRegimeTypeIdByCode(string $code): ?int
    {
        // Solo el código de la DIAN, `O-xx` (letra O). El `0-xx` (cero) ya no existe en el catálogo:
        // únicamente el endpoint heredado /create lo traduce antes de llegar aquí.
        $code = strtoupper(trim($code));

        return $this->id($this->table('shd_tax_regime_types')->whereRaw('UPPER(code) = ?', [$code]));
    }

    public function taxRegimeTypeDescriptions(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->table('shd_tax_regime_types')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get(['id', 'code', 'description'])
            ->map(static fn (object $row): array => ['id' => (int) $row->id, 'code' => (string) $row->code, 'description' => (string) $row->description])
            ->all();
    }

    public function taxpayerTypes(): array
    {
        return $this->table('shd_taxpayer_types')
            ->orderBy('id')
            ->get(['id', 'code', 'description'])
            ->map(static fn (object $row): array => ['id' => (int) $row->id, 'code' => (string) $row->code, 'description' => (string) $row->description])
            ->all();
    }

    public function formCatalogs(): array
    {
        $list = function (string $table, array $columns, string $order = 'description'): array {
            return $this->table($table)
                ->where(static fn ($q) => $q->whereNull('code')->orWhereNotIn('code', UnassignedCatalogCode::VALUES))
                ->orderBy($order)
                ->get($columns)
                ->map(static fn (object $row): array => (array) $row)
                ->all();
        };

        return [
            'countries' => $list('shd_countries', ['id', 'code', 'description']),
            'regions' => $list('shd_regions', ['id', 'code', 'description', 'country_id']),
            'cities' => array_map(static fn (array $city): array => $city + ['regionId' => $city['region_id']], $list('shd_cities', ['id', 'code', 'description', 'region_id'])),
            'identificationTypes' => $list('shd_identification_types', ['id', 'code', 'description']),
            'taxpayerTypes' => $list('shd_taxpayer_types', ['id', 'code', 'description']),
            'taxRegimeTypes' => $list('shd_tax_regime_types', ['id', 'code', 'description', 'category'], 'code'),
            'legislationTypes' => $list('shd_legislation_types', ['id', 'code', 'description'], 'code'),
            'emailTypes' => $list('shd_email_types', ['id', 'code', 'description'], 'code'),
        ];
    }

    public function thirdPartyIdByUuid(string $uuid): ?int
    {
        return $this->id($this->table('shd_third_parties')->where('uuid', $uuid));
    }

    public function taxRegimeTypeIncompatibilities(): array
    {
        return $this->table('shd_tax_regime_type_incompatibilities')
            ->get(['tax_regime_type_id', 'incompatible_tax_regime_type_id'])
            ->map(static fn (object $row): array => [(int) $row->tax_regime_type_id, (int) $row->incompatible_tax_regime_type_id])
            ->all();
    }

    public function emailTypeIdByCodeOrDescription(string $value): ?int
    {
        $value = mb_strtolower(trim($value));
        if ($value === '') {
            return null;
        }

        return $this->id($this->table('shd_email_types')->whereRaw('LOWER(TRIM(code)) = ?', [$value]))
            ?? $this->id($this->table('shd_email_types')->whereRaw('LOWER(TRIM(description)) = ?', [$value]));
    }

    public function emailTypesByIds(array $ids): array
    {
        return $ids === [] ? [] : $this->camelRows($this->table('shd_email_types')->whereIn('id', $ids)->get());
    }

    private function table(string $table): Builder
    {
        return $this->db()->table($table)->whereNull('deleted_at');
    }

    private function id(Builder $query): ?int
    {
        $id = $query->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @param  iterable<object>  $rows
     * @return list<array<string, mixed>>
     */
    private function camelRows(iterable $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            $item = [];
            foreach ((array) $row as $key => $value) {
                $item[Str::camel((string) $key)] = $value;
            }
            $result[] = $item;
        }

        return $result;
    }

    private function db(): ConnectionInterface
    {
        return DB::connection($this->connection);
    }
}
