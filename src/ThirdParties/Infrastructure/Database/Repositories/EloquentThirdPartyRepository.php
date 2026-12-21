<?php

declare(strict_types=1);
// Archivo en el cual se ejecutan las operaciones de persistencia y recuperación de datos de la entidad ThirdParty utilizando Eloquent ORM.

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\Support\Search\BaseSearchRepository;
use Sodeker\ThirdParties\Support\Search\SearchRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty as ThirdPartyEntity;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ReservedThirdPartyIdentification;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\ThirdParty;

final class EloquentThirdPartyRepository extends BaseSearchRepository implements SearchRepositoryInterface, ThirdPartyRepositoryInterface
{
    /** @return list<array{0: string, 1: string}> */
    protected function searchOrderColumns(): array
    {
        return [['full_name', 'asc']];
    }

    // Unificación de terceros (Deja un historial de cambios en ambos terceros)
    public function unifyThirdParty(int $thirdPartyId, array $events, int $disableBadThirdParty): void
    {
        $thirdParty = ThirdParty::lockForUpdate()->findOrFail($thirdPartyId);

        if ($disableBadThirdParty == 1) { // Si se debe inhabilitar el tercero origen
            $thirdParty->status = ThirdPartyStatus::Inactive->value;
        }

        // 2. Normalizar change_history
        $currentHistory = $thirdParty->change_history;
        if (! is_array($currentHistory)) {
            $currentHistory = [];
        }
        if (! isset($currentHistory['events']) || ! is_array($currentHistory['events'])) {
            $currentHistory['events'] = [];
        }

        // 3. Append todos los eventos tal cual (no actualizar unification, siempre agregar uno nuevo)
        $currentHistory['events'] = array_merge(
            $currentHistory['events'],
            $events
        );

        // 4. Persistir
        $thirdParty->change_history = $currentHistory;

        // metadata (usa el primer evento como referencia)
        $thirdParty->updated_at = $events[0]['performed_at'] ?? now();
        $thirdParty->updated_by = $events[0]['performed_by'] ?? null;

        $thirdParty->save();
    }

    // ----------------------------------------------------------------------
    // Refrescar terceros
    // ----------------------------------------------------------------------
    public function refresh(array $uuids): array
    {
        $result = [];
        foreach ($uuids as $uuid) {
            $thirdParty = $this->findByUuid($uuid);
            $result[] = $thirdParty;
        }

        return $result;
    }

    // ----------------------------------------------------------------------
    // Retorna el modelo Eloquent, servira para la busqueda del autocomplete
    // ----------------------------------------------------------------------
    protected function model(): string
    {
        return ThirdParty::class;
    }

    public function findById(?int $id): ?ThirdPartyEntity
    {
        $m = ThirdParty::query()
            ->leftJoin('shd_cities', function ($join) {
                $join->on('shd_third_parties.city_id', '=', 'shd_cities.id')
                    ->whereNull('shd_cities.deleted_at');
            })
            ->leftJoin('shd_cities as issuance_cities', function ($join) {
                $join->on('shd_third_parties.issuance_city_id', '=', 'issuance_cities.id')
                    ->whereNull('issuance_cities.deleted_at');
            })
            ->leftJoin('shd_countries', function ($join) {
                $join->on('shd_third_parties.country_id', '=', 'shd_countries.id')
                    ->whereNull('shd_countries.deleted_at');
            })
            ->leftJoin('shd_regions', function ($join) {
                $join->on('shd_third_parties.region_id', '=', 'shd_regions.id')
                    ->whereNull('shd_regions.deleted_at');
            })
            ->leftJoin('shd_identification_types', function ($join) {
                $join->on('shd_third_parties.identification_type_id', '=', 'shd_identification_types.id')
                    ->whereNull('shd_identification_types.deleted_at');
            })
            // Perfil tributario vigente (DOMA-183): persona, IVA y legislación viven en su versión abierta.
            ->leftJoin('shd_third_party_tax_profiles as tax_profile', function ($join) {
                $join->on('tax_profile.third_party_id', '=', 'shd_third_parties.id')
                    ->whereNull('tax_profile.valid_to')
                    ->whereNull('tax_profile.deleted_at');
            })
            ->leftJoin('shd_taxpayer_types', function ($join) {
                $join->on('tax_profile.taxpayer_type_id', '=', 'shd_taxpayer_types.id')
                    ->whereNull('shd_taxpayer_types.deleted_at');
            })
            ->leftJoin('shd_legislation_types', function ($join) {
                $join->on('tax_profile.legislation_type_id', '=', 'shd_legislation_types.id')
                    ->whereNull('shd_legislation_types.deleted_at');
            })
            ->where('shd_third_parties.id', $id)
            ->whereNull('shd_third_parties.deleted_at')
            ->select([
                'shd_third_parties.*',
                'shd_countries.description as country',
                'shd_regions.description as region',
                'shd_cities.description as city',
                'issuance_cities.description as issuance_city',
                'shd_identification_types.description as identification_type',
                'tax_profile.taxpayer_type_id',
                'tax_profile.vat_responsibility',
                'tax_profile.legislation_type_id',
                'shd_taxpayer_types.description as taxpayer_type',
                'shd_legislation_types.description as legislation_type',
            ])
            ->first();

        if ($m) {
            $types = $this->aggregatedThirdPartyTypesForThirdPartyId((int) $m->id);
            $m->third_party_types = $types['third_party_types'];
            $m->third_party_types_id = ! empty($types['third_party_types_id'])
                ? array_map('intval', explode(',', $types['third_party_types_id']))
                : [];

            $tax = $this->aggregatedTaxRegimesForThirdPartyId((int) $m->id);
            $m->tax_regime_type = $tax['tax_regime_type'];
            $m->tax_regime_types_id = $tax['tax_regime_types_id'];
            $m->tax_regime_type_id = $tax['tax_regime_type_id'];

            return $this->toDomain($m);
        }

        return null;
    }

    /**
     * Equivale a GROUP_CONCAT(DISTINCT ...) por third_party_id sin SQL crudo.
     *
     * @return array{third_party_types: string, third_party_types_id: string}
     */
    private function aggregatedThirdPartyTypesForThirdPartyId(int $thirdPartyId): array
    {
        $rows = DB::connection('tenant')
            ->table('shd_third_party_type_links as tpl')
            ->join('shd_third_party_types as tpt', function ($join) {
                $join->on('tpt.id', '=', 'tpl.third_party_type_id')
                    ->whereNull('tpt.deleted_at');
            })
            ->where('tpl.third_party_id', $thirdPartyId)
            ->whereNull('tpl.deleted_at')
            ->select(['tpt.id', 'tpt.description'])
            ->get();

        $byId = $rows->unique('id')->values();
        $thirdPartyTypes = $byId->pluck('description')->unique()->sort()->implode(', ');
        $thirdPartyTypesId = $byId->sortBy('id')->pluck('id')->implode(',');

        return [
            'third_party_types' => (string) $thirdPartyTypes,
            'third_party_types_id' => (string) $thirdPartyTypesId,
        ];
    }

    /**
     * Equivale a la subconsulta de regímenes (GROUP_CONCAT DISTINCT + MIN(id)).
     *
     * @return array{tax_regime_type: string, tax_regime_types_id: string, tax_regime_type_id: int}
     */
    private function aggregatedTaxRegimesForThirdPartyId(int $thirdPartyId): array
    {
        $rows = DB::connection('tenant')
            ->table('shd_third_party_tax_regimes_links as trl')
            ->join('shd_tax_regime_types as trt', function ($join) {
                $join->on('trt.id', '=', 'trl.tax_regime_type_id')
                    ->whereNull('trt.deleted_at');
            })
            ->where('trl.third_party_id', $thirdPartyId)
            ->whereNull('trl.deleted_at')
            ->where(fn ($q) => $q->whereNull('trl.valid_from')->orWhere('trl.valid_from', '<=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('trl.valid_to')->orWhere('trl.valid_to', '>=', now()->toDateString()))
            ->select(['trt.id', 'trt.description'])
            ->get();

        $byId = $rows->unique('id')->values();
        $taxRegimeType = $byId->pluck('description')->unique()->sort()->implode(', ');
        $taxRegimeTypesId = $byId->sortBy('id')->pluck('id')->implode(',');
        $taxRegimeTypeId = $byId->isEmpty() ? 0 : (int) $byId->min('id');

        return [
            'tax_regime_type' => (string) $taxRegimeType,
            'tax_regime_types_id' => (string) $taxRegimeTypesId,
            'tax_regime_type_id' => $taxRegimeTypeId,
        ];
    }

    public function findByUuid(string $uuid): ?ThirdPartyEntity
    {
        $m = ThirdParty::query()
            ->leftJoin('shd_cities', function ($join) {
                $join->on('shd_third_parties.city_id', '=', 'shd_cities.id')
                    ->whereNull('shd_cities.deleted_at');
            })
            ->leftJoin('shd_cities as issuance_cities', function ($join) {
                $join->on('shd_third_parties.issuance_city_id', '=', 'issuance_cities.id')
                    ->whereNull('issuance_cities.deleted_at');
            })
            ->leftJoin('shd_countries', function ($join) {
                $join->on('shd_third_parties.country_id', '=', 'shd_countries.id')
                    ->whereNull('shd_countries.deleted_at');
            })
            ->leftJoin('shd_regions', function ($join) {
                $join->on('shd_third_parties.region_id', '=', 'shd_regions.id')
                    ->whereNull('shd_regions.deleted_at');
            })
            ->leftJoin('shd_identification_types', function ($join) {
                $join->on('shd_third_parties.identification_type_id', '=', 'shd_identification_types.id')
                    ->whereNull('shd_identification_types.deleted_at');
            })
            // Perfil tributario vigente (DOMA-183): persona, IVA y legislación viven en su versión abierta.
            ->leftJoin('shd_third_party_tax_profiles as tax_profile', function ($join) {
                $join->on('tax_profile.third_party_id', '=', 'shd_third_parties.id')
                    ->whereNull('tax_profile.valid_to')
                    ->whereNull('tax_profile.deleted_at');
            })
            ->leftJoin('shd_taxpayer_types', function ($join) {
                $join->on('tax_profile.taxpayer_type_id', '=', 'shd_taxpayer_types.id')
                    ->whereNull('shd_taxpayer_types.deleted_at');
            })
            ->leftJoin('shd_legislation_types', function ($join) {
                $join->on('tax_profile.legislation_type_id', '=', 'shd_legislation_types.id')
                    ->whereNull('shd_legislation_types.deleted_at');
            })
            ->where('shd_third_parties.uuid', $uuid)
            ->whereNull('shd_third_parties.deleted_at')
            ->select([
                'shd_third_parties.*',
                'shd_countries.description as country',
                'shd_regions.description as region',
                'shd_cities.description as city',
                'issuance_cities.description as issuance_city',
                'shd_identification_types.description as identification_type',
                'tax_profile.taxpayer_type_id',
                'tax_profile.vat_responsibility',
                'tax_profile.legislation_type_id',
                'shd_taxpayer_types.description as taxpayer_type',
                'shd_legislation_types.description as legislation_type',
            ])
            ->first();

        if (! $m) {
            return null;
        }

        // dd($m->thirdPartyTypesLinks()->get()->toArray());

        $types = DB::connection('tenant')
            ->table('shd_third_party_type_links as tpl')
            ->join('shd_third_party_types as tpt', function ($join) {
                $join->on('tpt.id', '=', 'tpl.third_party_type_id')
                    ->whereNull('tpt.deleted_at');
            })
            ->whereNull('tpl.deleted_at')
            ->where('tpl.third_party_id', $m->id)
            ->select('tpt.id', 'tpt.description')
            ->get();

        $m->third_party_types = $types->pluck('description')->implode(', ');
        $m->third_party_types_id = $types->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        $taxRegimes = DB::connection('tenant')
            ->table('shd_third_party_tax_regimes_links as trl')
            ->join('shd_tax_regime_types as trt', function ($join) {
                $join->on('trt.id', '=', 'trl.tax_regime_type_id')
                    ->whereNull('trt.deleted_at');
            })
            ->whereNull('trl.deleted_at')
            ->where('trl.third_party_id', $m->id)
            ->where(fn ($q) => $q->whereNull('trl.valid_from')->orWhere('trl.valid_from', '<=', now()->toDateString()))
            ->where(fn ($q) => $q->whereNull('trl.valid_to')->orWhere('trl.valid_to', '>=', now()->toDateString()))
            ->select('trt.id', 'trt.description')
            ->get();

        $m->tax_regime_type = $taxRegimes->pluck('description')->implode(', ');
        // toDomain() usa explode(',', …) como en findById; debe ser cadena CSV, no array.
        $m->tax_regime_types_id = $taxRegimes->pluck('id')->map(fn ($id) => (int) $id)->implode(',');

        return $this->toDomain($m);
    }

    public function findByIdentificationNumber(string $identificationNumber): ?ThirdPartyEntity
    {
        $m = ThirdParty::query()
            ->leftJoin('shd_cities', function ($join) {
                $join->on('shd_third_parties.city_id', '=', 'shd_cities.id')
                    ->whereNull('shd_cities.deleted_at');
            })
            ->leftJoin('shd_cities as issuance_cities', function ($join) {
                $join->on('shd_third_parties.issuance_city_id', '=', 'issuance_cities.id')
                    ->whereNull('issuance_cities.deleted_at');
            })
            ->leftJoin('shd_countries', function ($join) {
                $join->on('shd_third_parties.country_id', '=', 'shd_countries.id')
                    ->whereNull('shd_countries.deleted_at');
            })
            ->leftJoin('shd_regions', function ($join) {
                $join->on('shd_third_parties.region_id', '=', 'shd_regions.id')
                    ->whereNull('shd_regions.deleted_at');
            })
            ->leftJoin('shd_identification_types', function ($join) {
                $join->on('shd_third_parties.identification_type_id', '=', 'shd_identification_types.id')
                    ->whereNull('shd_identification_types.deleted_at');
            })
            // Perfil tributario vigente (DOMA-183): persona, IVA y legislación viven en su versión abierta.
            ->leftJoin('shd_third_party_tax_profiles as tax_profile', function ($join) {
                $join->on('tax_profile.third_party_id', '=', 'shd_third_parties.id')
                    ->whereNull('tax_profile.valid_to')
                    ->whereNull('tax_profile.deleted_at');
            })
            ->leftJoin('shd_taxpayer_types', function ($join) {
                $join->on('tax_profile.taxpayer_type_id', '=', 'shd_taxpayer_types.id')
                    ->whereNull('shd_taxpayer_types.deleted_at');
            })
            ->leftJoin('shd_legislation_types', function ($join) {
                $join->on('tax_profile.legislation_type_id', '=', 'shd_legislation_types.id')
                    ->whereNull('shd_legislation_types.deleted_at');
            })
            // ->leftJoin('shd_taxpayer_types', function($join) {
            //     $join->on('shd_third_parties.taxpayer_type_id', '=', 'shd_taxpayer_types.id')
            //         ->whereNull('shd_taxpayer_types.deleted_at');
            // })
            // ->leftJoinSub($typesSub, 'tpt_agg', function ($join) {
            //     $join->on('tpt_agg.third_party_id', '=', 'shd_third_parties.id');
            // })
            ->where('shd_third_parties.identification_number', $identificationNumber)
            ->whereNull('shd_third_parties.deleted_at')
            ->select([
                'shd_third_parties.*',
                'shd_countries.description as country',
                'shd_regions.description as region',
                'shd_cities.description as city',
                'issuance_cities.description as issuance_city',
                'shd_identification_types.description as identification_type',
                'tax_profile.taxpayer_type_id',
                'tax_profile.vat_responsibility',
                'tax_profile.legislation_type_id',
                'shd_taxpayer_types.description as taxpayer_type',
                'shd_legislation_types.description as legislation_type',
            ])
            ->first();

        if ($m) {
            $types = $this->aggregatedThirdPartyTypesForThirdPartyId((int) $m->id);
            $m->third_party_types = $types['third_party_types'];
            $m->third_party_types_id = ! empty($types['third_party_types_id'])
                ? array_map('intval', explode(',', $types['third_party_types_id']))
                : [];

            $tax = $this->aggregatedTaxRegimesForThirdPartyId((int) $m->id);
            $m->tax_regime_type = $tax['tax_regime_type'];
            $m->tax_regime_types_id = $tax['tax_regime_types_id'];
            $m->tax_regime_type_id = $tax['tax_regime_type_id'];

            return $this->toDomain($m);
        }

        return null;
    }

    public function save(ThirdPartyEntity $p): ThirdPartyEntity
    {
        return DB::connection($this->tenantDatabaseConnection())->transaction(function () use ($p) {
            $m = new ThirdParty;
            $m->uuid = $p->uuid();
            $m->identification_type_id = $p->identificationTypeId();
            $m->country_id = $p->countryId();
            $m->region_id = $p->regionId();
            $m->city_id = $p->cityId();
            $m->issuance_city_id = $p->issuanceCityId();
            $m->identification_number = $p->identificationNumber();
            $m->dv = $p->dv();
            $m->first_name = $p->firstName();
            $m->other_names = $p->otherName();
            $m->first_last_name = $p->firstLastName();
            $m->second_last_name = $p->secondLastName();
            $m->full_name = $p->fullName();
            $m->company_name = $p->companyName();
            $m->search_name = $p->searchName();
            $m->address = $p->address();
            $m->phone_code = $p->phoneCode();
            $m->phone_number = $p->phoneNumber();
            $m->contact_phone_code = $p->contactPhoneCode();
            $m->contact_phone_number = $p->contactPhoneNumber();
            $m->status = $p->status()->value;
            $m->creation_source = $p->creationSource()?->value;
            $m->change_history = $p->changeHistory();
            $m->created_by = $p->createdBy();
            $m->updated_by = $p->updatedBy();
            $m->created_at = now();
            $m->updated_at = now();
            $m->save();

            // Recargar el modelo para obtener el ID generado
            $m->refresh();

            // Persona, IVA, legislación y responsabilidades los guarda el perfil tributario (TaxProfiles).
            $this->hydrateThirdPartyModelAggregates($m);

            return $this->toDomain($m);
        });
    }

    public function update(ThirdPartyEntity $u): void
    {
        DB::connection($this->tenantDatabaseConnection())->transaction(function () use ($u) {
            // Obtener el change_history actual en la base de datos
            $m = ThirdParty::where('uuid', $u->uuid())->first();
            $dbChangeHistory = $m ? $m->change_history : null;

            // Normalizar el formato de changeHistory como un array con clave 'events'
            if (empty($dbChangeHistory)) {
                // Si no hay historial previo, iniciar el array de eventos
                $normalizedChangeHistory = ['events' => []];
            } else {
                // Asegurarse de que es un array decodificado y tenga la clave 'events'
                if (is_string($dbChangeHistory)) {
                    // Puede venir como string (json)
                    $dbChangeHistoryArr = json_decode($dbChangeHistory, true) ?: [];
                } else {
                    $dbChangeHistoryArr = (array) $dbChangeHistory;
                }
                // Si viene directo con la clave 'events', usar (o si está vacío)
                if (array_key_exists('events', $dbChangeHistoryArr) && is_array($dbChangeHistoryArr['events'])) {
                    $normalizedChangeHistory = $dbChangeHistoryArr;
                } else {
                    // Si viene como array plano de eventos, normalizamos a ['events'=>...]
                    if (is_array($dbChangeHistoryArr) && array_values($dbChangeHistoryArr) === $dbChangeHistoryArr) {
                        $normalizedChangeHistory = ['events' => $dbChangeHistoryArr];
                    } else {
                        $normalizedChangeHistory = ['events' => []];
                    }
                }
            }

            // Ahora append al array 'events' el nuevo evento
            $lastChangeHistory = $u->changeHistory(); // Esto debería ser el array de este update, por ejemplo ['type'=>..., 'performed_at'=>..., ...]
            if ($lastChangeHistory) {
                $normalizedChangeHistory['events'][] = $lastChangeHistory;
            }

            $changeHistory = $normalizedChangeHistory;
            // $m = ThirdParty::where('uuid', $u->uuid())->first();
            // dd($changeHistory);
            if ($m) {
                $m->identification_type_id = $u->identificationTypeId();
                $m->country_id = $u->countryId();
                $m->region_id = $u->regionId();
                $m->city_id = $u->cityId();
                $m->issuance_city_id = $u->issuanceCityId();
                $m->identification_number = $u->identificationNumber();
                $m->dv = $u->dv();
                $m->first_name = $u->firstName();
                $m->other_names = $u->otherName();
                $m->first_last_name = $u->firstLastName();
                $m->second_last_name = $u->secondLastName();
                $m->full_name = $u->fullName();
                $m->company_name = $u->companyName();
                $m->search_name = $u->searchName();
                $m->address = $u->address();
                $m->phone_code = $u->phoneCode();
                $m->phone_number = $u->phoneNumber();
                $m->contact_phone_code = $u->contactPhoneCode();
                $m->contact_phone_number = $u->contactPhoneNumber();
                $m->status = $u->status()->value; // Extraer el valor entero del ValueObject
                $m->change_history = $changeHistory;
                $m->updated_by = $u->updatedBy();
                $m->updated_at = now();
                $m->save();
            }
            // Persona, IVA, legislación y responsabilidades los guarda el perfil tributario (TaxProfiles).
        });
    }

    public function delete(int $id): void
    {
        ThirdParty::where('id', $id)->delete();
    }

    public function list(): array
    {
        // $thirdParties = ThirdParty::orderByDesc('id')->limit(20)->get()->map(fn($m) => $this->toDomain($m))->all(); // Últimos 20 registros
        $thirdParties = ThirdParty::all()->map(fn ($m) => $this->toDomain($m))->all(); // Todos los terceros
        $total = ThirdParty::count();

        return [
            'data' => $thirdParties,
            'total' => $total,
        ];
    }

    public function listAllActive(): array
    {
        $items = ThirdParty::select(['id', 'identification_number', 'full_name'])
            ->where('status', '1')
            ->get();

        $result = [];
        foreach ($items as $item) {
            $result[] = [
                'id' => $item->id,
                'identification_number' => $item->identification_number,
                'full_name' => $item->full_name,
            ];
        }

        return [
            'data' => $result,
            'total' => count($result),
        ];
    }

    public function getAll(array $filters): array
    {
        $q = $this->thirdPartiesQueryWithCatalogJoins();
        $this->excludeReservedThirdParties($q);
        $this->applyIndexFilters($q, $filters);

        $this->applyThirdPartyTypeFilter($q, $filters);

        $rows = $q->orderBy('shd_third_parties.full_name')->get();

        $entities = [];
        foreach ($rows as $m) {
            $this->hydrateThirdPartyModelAggregates($m);
            $entities[] = $this->toDomain($m);
        }

        return [
            'data' => $entities,
            'total' => count($entities),
        ];
    }

    public function paginate(array $filters, int $page, int $perPage): array
    {
        // La búsqueda global (`search`) de terceros apunta únicamente a
        // `search_name`: un término no debe traer registros por coincidencias
        // en dirección, correo, teléfono u otras columnas.
        if (! empty($filters['search']) && empty($filters['search_name'])) {
            $filters['search_name'] = trim((string) $filters['search']);
        }
        unset($filters['search']);

        $q = $this->thirdPartiesQueryWithCatalogJoins();
        $this->excludeReservedThirdParties($q);
        $this->applyIndexFilters($q, $filters);

        $this->applyThirdPartyTypeFilter($q, $filters);

        $total = (clone $q)->count();
        $rows = $q->orderBy('shd_third_parties.full_name')
            ->forPage($page, $perPage)
            ->get();

        $entities = [];
        foreach ($rows as $m) {
            $this->hydrateThirdPartyModelAggregates($m);
            $entities[] = $this->toDomain($m);
        }

        return [
            'data' => $entities,
            'total' => $total,
        ];
    }

    /**
     * Filtros del Index: igualdad estricta en FKs/flags, WHERE EXISTS en
     * tablas de vínculos (tipo tercero / régimen) y LIKE en textos restantes.
     *
     * @param  array<string, mixed>  $filters
     */
    /** Los terceros «Sin Asignar» y «Sin Configurar» nunca se listan (ReservedThirdPartyIdentification). */
    private function excludeReservedThirdParties(Builder $query): void
    {
        $query->where(static fn (Builder $q) => $q
            ->whereNull('shd_third_parties.identification_number')
            ->orWhereNotIn('shd_third_parties.identification_number', ReservedThirdPartyIdentification::VALUES));
    }

    private function applyIndexFilters(Builder $query, array $filters): void
    {
        $exactColumns = [
            'identification_type_id',
            'country_id',
            'region_id',
            'city_id',
            'taxpayer_type_id',
            'vat_responsibility',
            'legislation_type_id',
            'status',
        ];

        $remaining = $filters;

        foreach ($exactColumns as $column) {
            if (! array_key_exists($column, $filters)) {
                continue;
            }

            $value = $filters[$column];
            unset($remaining[$column]);

            if ($value === null || $value === '') {
                continue;
            }

            $table = in_array($column, ['taxpayer_type_id', 'vat_responsibility', 'legislation_type_id'], true)
                ? 'tax_profile'
                : 'shd_third_parties';
            $query->where($table.'.'.$column, $value);
        }

        // Los tipos los filtra applyThirdPartyTypeFilter (por id o por código).
        unset($remaining['third_party_type_id'], $remaining['third_party_type_code']);

        $taxRegimeTypeId = $filters['tax_regime_type_id'] ?? null;
        unset($remaining['tax_regime_type_id']);
        if ($taxRegimeTypeId !== null && $taxRegimeTypeId !== '') {
            $query->whereExists(function ($sub) use ($taxRegimeTypeId): void {
                $sub->selectRaw('1')
                    ->from('shd_third_party_tax_regimes_links')
                    ->whereColumn('shd_third_party_tax_regimes_links.third_party_id', 'shd_third_parties.id')
                    ->where('shd_third_party_tax_regimes_links.tax_regime_type_id', $taxRegimeTypeId)
                    ->whereNull('shd_third_party_tax_regimes_links.deleted_at')
                    ->where(fn ($q) => $q->whereNull('shd_third_party_tax_regimes_links.valid_to')->orWhere('shd_third_party_tax_regimes_links.valid_to', '>=', now()->toDateString()));
            });
        }

        unset($remaining['page'], $remaining['per_page']);

        $model = new ThirdParty;
        $allowedColumns = $model->getConnection()
            ->getSchemaBuilder()
            ->getColumnListing($model->getTable());

        if (empty($filters['include_change_history'])) {
            $allowedColumns = array_values(array_filter(
                $allowedColumns,
                static fn (string $column): bool => $column !== 'change_history',
            ));
        }

        self::applyPaginateColumnFilters(
            $query,
            $remaining,
            $allowedColumns,
            'shd_third_parties',
        );
    }

    /**
     * Consulta base con joins de catálogo (misma idea que findById / findByUuid).
     */
    private function thirdPartiesQueryWithCatalogJoins()
    {
        return ThirdParty::query()
            ->leftJoin('shd_cities', function ($join) {
                $join->on('shd_third_parties.city_id', '=', 'shd_cities.id')
                    ->whereNull('shd_cities.deleted_at');
            })
            ->leftJoin('shd_cities as issuance_cities', function ($join) {
                $join->on('shd_third_parties.issuance_city_id', '=', 'issuance_cities.id')
                    ->whereNull('issuance_cities.deleted_at');
            })
            ->leftJoin('shd_countries', function ($join) {
                $join->on('shd_third_parties.country_id', '=', 'shd_countries.id')
                    ->whereNull('shd_countries.deleted_at');
            })
            ->leftJoin('shd_regions', function ($join) {
                $join->on('shd_third_parties.region_id', '=', 'shd_regions.id')
                    ->whereNull('shd_regions.deleted_at');
            })
            ->leftJoin('shd_identification_types', function ($join) {
                $join->on('shd_third_parties.identification_type_id', '=', 'shd_identification_types.id')
                    ->whereNull('shd_identification_types.deleted_at');
            })
            // Perfil tributario vigente (DOMA-183): persona, IVA y legislación viven en su versión abierta.
            ->leftJoin('shd_third_party_tax_profiles as tax_profile', function ($join) {
                $join->on('tax_profile.third_party_id', '=', 'shd_third_parties.id')
                    ->whereNull('tax_profile.valid_to')
                    ->whereNull('tax_profile.deleted_at');
            })
            ->leftJoin('shd_taxpayer_types', function ($join) {
                $join->on('tax_profile.taxpayer_type_id', '=', 'shd_taxpayer_types.id')
                    ->whereNull('shd_taxpayer_types.deleted_at');
            })
            ->leftJoin('shd_legislation_types', function ($join) {
                $join->on('tax_profile.legislation_type_id', '=', 'shd_legislation_types.id')
                    ->whereNull('shd_legislation_types.deleted_at');
            })
            ->whereNull('shd_third_parties.deleted_at')
            ->where('shd_third_parties.id', '!=', 0)
            ->select([
                'shd_third_parties.*',
                'shd_countries.description as country',
                'shd_regions.description as region',
                'shd_cities.description as city',
                'issuance_cities.description as issuance_city',
                'shd_identification_types.description as identification_type',
                'tax_profile.taxpayer_type_id',
                'tax_profile.vat_responsibility',
                'tax_profile.legislation_type_id',
                'shd_taxpayer_types.description as taxpayer_type',
                'shd_legislation_types.description as legislation_type',
            ]);
    }

    /**
     * Filtra los terceros que tengan al menos un vínculo activo a alguno de los tipos
     * pedidos, por id (`third_party_type_id`) o por código (`third_party_type_code`,
     * sin importar mayúsculas). Cada uno acepta un valor o una lista; con los dos, basta
     * con uno de los tipos.
     *
     * Falla cerrado: si se pidió filtrar por tipo y no queda ningún id o código válido
     * (por ejemplo, una lista vacía), no devuelve terceros. Nunca lista todos por omisión.
     * Sin la clave, o con `null` o '', no filtra.
     *
     * @param  Builder<ThirdParty>  $q
     * @param  array<string, mixed>  $filters
     */
    private function applyThirdPartyTypeFilter($q, array $filters): void
    {
        $ids = self::typeFilterValues($filters, 'third_party_type_id');
        $codes = self::typeFilterValues($filters, 'third_party_type_code');

        if ($ids === null && $codes === null) {
            return;
        }

        $ids = $ids === null ? [] : array_values(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0,
        ));
        $codes = $codes === null ? [] : array_values(array_filter(
            array_map(static fn (mixed $code): string => strtoupper(trim((string) $code)), $codes),
            static fn (string $code): bool => $code !== '',
        ));

        if ($ids === [] && $codes === []) {
            $q->whereRaw('1 = 0');

            return;
        }

        $q->whereExists(function ($sub) use ($ids, $codes): void {
            $sub->select(DB::raw(1))
                ->from('shd_third_party_type_links as tpl_filter')
                ->join('shd_third_party_types as tpt_filter', 'tpt_filter.id', '=', 'tpl_filter.third_party_type_id')
                ->whereColumn('tpl_filter.third_party_id', 'shd_third_parties.id')
                ->whereNull('tpl_filter.deleted_at')
                ->whereNull('tpt_filter.deleted_at')
                ->where(static function ($match) use ($ids, $codes): void {
                    if ($ids !== []) {
                        $match->orWhereIn('tpl_filter.third_party_type_id', $ids);
                    }
                    if ($codes !== []) {
                        $match->orWhereIn(DB::raw('UPPER(tpt_filter.code)'), $codes);
                    }
                });
        });
    }

    /**
     * Valores pedidos para un filtro de tipo: `null` si no se pidió (sin la clave, `null`
     * o ''), o la lista tal como llegó (puede quedar vacía).
     *
     * @param  array<string, mixed>  $filters
     * @return list<mixed>|null
     */
    private static function typeFilterValues(array $filters, string $key): ?array
    {
        if (! array_key_exists($key, $filters)) {
            return null;
        }

        $value = $filters[$key];
        if ($value === null || $value === '') {
            return null;
        }

        return array_values(is_array($value) ? $value : [$value]);
    }

    private function hydrateThirdPartyModelAggregates(ThirdParty $m): void
    {
        $types = $this->aggregatedThirdPartyTypesForThirdPartyId((int) $m->id);
        $m->third_party_types = $types['third_party_types'];
        $m->third_party_types_id = ! empty($types['third_party_types_id'])
            ? array_map('intval', explode(',', $types['third_party_types_id']))
            : [];

        $tax = $this->aggregatedTaxRegimesForThirdPartyId((int) $m->id);
        $m->tax_regime_type = $tax['tax_regime_type'];
        $m->tax_regime_types_id = $tax['tax_regime_types_id'];
        $m->tax_regime_type_id = $tax['tax_regime_type_id'];
    }

    private function normalizeChangeHistoryFromModel(mixed $raw): ?array
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    private function toDomain(ThirdParty $m): ThirdPartyEntity
    {
        return new ThirdPartyEntity(
            id: (int) $m->id,
            uuid: ! empty($m->uuid) ? $m->uuid : 'SIN DEFINIR',
            // Estos campos son opcionales según la configuración de los tipos de
            // tercero: se propaga el null tal cual. Rellenarlos con 0 o
            // 'SIN DEFINIR' haría que al reeditar el tercero se guardara el
            // placeholder como si fuera el dato real.
            identificationTypeId: ! empty($m->identification_type_id) ? (int) $m->identification_type_id : null,
            countryId: ! empty($m->country_id) ? (int) $m->country_id : null,
            regionId: $m->region_id !== null ? (int) $m->region_id : null,
            cityId: $m->city_id !== null ? (int) $m->city_id : null,
            issuanceCityId: $m->issuance_city_id !== null ? (int) $m->issuance_city_id : null,
            taxRegimeTypeId: $m->tax_regime_types_id ? array_map('intval', explode(',', $m->tax_regime_types_id)) : [],
            vatResponsibility: $m->vat_responsibility,
            taxpayerTypeId: $m->taxpayer_type_id !== null ? (int) $m->taxpayer_type_id : null,
            legislationTypeId: ! empty($m->legislation_type_id) ? (int) $m->legislation_type_id : null,
            identificationNumber: ! empty($m->identification_number) ? $m->identification_number : null,
            dv: $m->dv,
            firstName: $m->first_name,
            otherName: $m->other_names,
            firstLastName: $m->first_last_name,
            secondLastName: $m->second_last_name,
            fullName: $m->full_name,
            companyName: $m->company_name,
            searchName: ! empty($m->search_name) ? $m->search_name : 'SIN DEFINIR',
            address: ! empty($m->address) ? $m->address : null,
            phoneCode: $m->phone_code ?: null,
            phoneNumber: ! empty($m->phone_number) ? $m->phone_number : null,
            contactPhoneCode: $m->contact_phone_code,
            contactPhoneNumber: $m->contact_phone_number,
            status: ThirdPartyStatus::from($m->status ?? 0),
            country: $m->country,
            region: $m->region,
            city: $m->city,
            issuanceCity: $m->issuance_city,
            identificationType: $m->identification_type,
            thirdPartyTypes: $m->third_party_types,
            thirdPartyTypesId: $m->third_party_types_id,
            taxRegimeType: $m->tax_regime_type,
            taxpayerType: $m->taxpayer_type,
            legislationType: $m->legislation_type,
            createdBy: ! empty($m->created_by) ? (string) $m->created_by : '',
            updatedBy: ! empty($m->updated_by) ? (string) $m->updated_by : '',
            createdAt: new \DateTimeImmutable($m->created_at?->toAtomString() ?? 'now'),
            updatedAt: new \DateTimeImmutable($m->updated_at?->toAtomString() ?? 'now'),
            deletedAt: $m->deleted_at ? new \DateTimeImmutable($m->deleted_at->toAtomString()) : null,
            changeHistory: $this->normalizeChangeHistoryFromModel($m->change_history),
            creationSource: $m->creation_source !== null ? CreationSource::from((int) $m->creation_source) : null,
        );
    }

    public function findStatusesByIdentificationNumbers(array $identificationNumbers): array
    {
        $numbers = array_values(array_unique(array_filter(
            array_map('strval', $identificationNumbers),
            static fn (string $number): bool => $number !== '',
        )));
        if ($numbers === []) {
            return [];
        }

        $statuses = [];
        ThirdParty::query()
            ->whereIn('identification_number', $numbers)
            ->whereNull('deleted_at')
            ->get(['identification_number', 'status', 'search_name'])
            ->each(function (ThirdParty $row) use (&$statuses): void {
                $statuses[(string) $row->identification_number] = [
                    'status' => (string) $row->status,
                    'search_name' => (string) $row->search_name,
                ];
            });

        return $statuses;
    }

    public function identificationNumberExists(array $filtersToValidate): bool
    {
        $identificationNumber = $filtersToValidate[0] ?? null;
        $id = $filtersToValidate[1] ?? null;

        if (! $identificationNumber) {
            // Si no hay número de identificación, por defecto no existe.
            return false;
        }

        $query = ThirdParty::where('identification_number', $identificationNumber);

        if ($id) {
            // Excluir el registro con este id si está editando
            $query->where('id', '!=', $id);
        }

        // Retornar true si se encuentra coincidencia
        return $query->exists();
    }

    private function tenantDatabaseConnection(): string
    {
        return (string) config('database.tenant_connection', 'tenant');
    }
}
