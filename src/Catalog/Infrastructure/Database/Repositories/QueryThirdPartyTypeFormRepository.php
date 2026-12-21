<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Infrastructure\Database\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyTypeFormRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyTypeForms;
use Sodeker\ThirdParties\Support\Catalog\UnassignedCatalogCode;

/** Tipos tercero de la empresa con sus módulos, formularios y obligatorios (base tenant). */
final class QueryThirdPartyTypeFormRepository implements ThirdPartyTypeFormRepositoryInterface
{
    public function __construct(private readonly string $connection) {}

    public function all(): array
    {
        $types = $this->db()->table('shd_third_party_types')
            ->whereNull('deleted_at')
            // «Sin asignar»: tipo técnico de importaciones viejas, no se ofrece.
            ->whereNotIn('code', UnassignedCatalogCode::VALUES)
            ->orderBy('description')
            // Todas las columnas: `is_base` solo existe desde la migración de tipos base de
            // Suite, y una empresa que aún no la corrió no debe fallar al listar tipos.
            ->get();

        if ($types->isEmpty()) {
            return [];
        }

        $typeForms = $this->db()->table('shd_third_party_type_forms')
            ->whereIn('third_party_type_id', $types->pluck('id')->all())
            ->where('status', '1')
            ->get(['id', 'third_party_type_id', 'form_code']);

        $fields = $this->db()->table('shd_third_party_type_form_fields')
            ->whereIn('third_party_type_form_id', $typeForms->pluck('id')->all())
            ->where('required', '1')
            ->get(['third_party_type_form_id', 'field_code'])
            ->groupBy('third_party_type_form_id');

        $modulesByType = $this->db()->table('shd_third_party_type_modules')
            ->whereIn('third_party_type_id', $types->pluck('id')->all())
            ->whereNull('deleted_at')
            ->orderBy('module_code')
            ->get(['third_party_type_id', 'module_code'])
            ->groupBy('third_party_type_id');

        $formsByType = $typeForms->groupBy('third_party_type_id');

        return $types->map(static function (object $type) use ($formsByType, $fields, $modulesByType): ThirdPartyTypeForms {
            $required = [];
            foreach ($formsByType->get($type->id) ?? [] as $typeForm) {
                $required[(string) $typeForm->form_code] = ($fields->get($typeForm->id) ?? collect())
                    ->pluck('field_code')
                    ->map(static fn (mixed $code): string => (string) $code)
                    ->values()
                    ->all();
            }

            return new ThirdPartyTypeForms(
                id: (int) $type->id,
                code: (string) $type->code,
                description: (string) $type->description,
                active: (string) $type->status === '1',
                requiredFieldsByForm: $required,
                moduleCodes: ($modulesByType->get($type->id) ?? collect())
                    ->pluck('module_code')
                    ->map(static fn (mixed $code): string => (string) $code)
                    ->values()
                    ->all(),
                isBase: (bool) ($type->is_base ?? false),
            );
        })->values()->all();
    }

    private function db(): ConnectionInterface
    {
        return DB::connection($this->connection);
    }
}
