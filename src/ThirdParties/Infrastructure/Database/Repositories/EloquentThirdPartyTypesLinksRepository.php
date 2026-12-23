<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyTypesLink as ThirdPartyTypesLinkEntity;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\ThirdPartyTypesLink;

final class EloquentThirdPartyTypesLinksRepository implements ThirdPartyTypesLinksRepositoryInterface
{
    public function save(ThirdPartyTypesLinkEntity $p): ThirdPartyTypesLinkEntity
    {
        return DB::connection($this->tenantDatabaseConnection())->transaction(function () use ($p) {
            $m = new ThirdPartyTypesLink;
            $m->uuid = $p->uuid();
            $m->third_party_id = $p->thirdPartyId();
            $m->third_party_type_id = $p->thirdPartyTypeId();
            $m->created_by = $p->createdBy();
            $m->updated_by = $p->updatedBy();
            $m->created_at = now();
            $m->updated_at = now();
            $m->save();

            // Recargar el modelo para obtener el ID generado
            $m->refresh();

            // Retornar la entidad del dominio con el ID actualizado
            return $this->toDomain($m);
        });
    }

    /**
     * Actualiza los vínculos entre un tercero y sus tipos de tercero en la tabla third_party_types_links.
     *
     * - Para el thirdPartyId recibido, busca todos los vínculos existentes.
     * - Por cada tipo de tercero recibido en thirdPartyTypesId:
     *      - Si ya existe activo (no eliminado), solo actualiza updated_by y updated_at.
     *      - Si existe pero eliminado (tiene deleted_at), lo reactiva (pone deleted_at en null, actualiza updated_by y updated_at).
     *      - Si no existe ningún vínculo para ese tipo, crea un registro nuevo (se debe generar uuid, complete los campos).
     * - Para los tipos actualmente activos en BD que NO están en el array recibido, los marca como eliminados (actualiza deleted_at, updated_by y updated_at).
     *
     * @param  array  $payload  ['thirdPartyId' => int, 'thirdPartyTypesId' => array, 'actorId' => int]
     */
    public function update(array $payload): void
    {
        DB::connection($this->tenantDatabaseConnection())->transaction(function () use ($payload) {
            $thirdPartyId = $payload['thirdPartyId'];
            $newTipoIds = array_map('intval', $payload['thirdPartyTypesId'] ?? []);
            $actorUuid = $payload['actorUuid'];

            // Obtener TODOS los vínculos (activos y eliminados) del thirdPartyId
            $currentLinks = ThirdPartyTypesLink::where('third_party_id', $thirdPartyId)->get();

            // Mapear los vínculos actuales por third_party_type_id
            $linksByType = [];
            foreach ($currentLinks as $link) {
                $linksByType[(int) $link->third_party_type_id] = $link;
            }

            $now = now();

            // Actualiza o crea vínculos para los tipos recibidos en el payload
            foreach ($newTipoIds as $tipoId) {
                // Si ya existe como vínculo:
                if (isset($linksByType[$tipoId])) {
                    $link = $linksByType[$tipoId];
                    if ($link->deleted_at) {
                        // Si estaba eliminado, reactívalo
                        $link->deleted_at = null;
                    }
                    // En cualquier caso, actualizar el updated_by/updated_at
                    $link->updated_by = $actorUuid;
                    $link->updated_at = $now;
                    $link->save();
                } else {
                    // Si no existe, crear nuevo vínculo
                    $newLink = new ThirdPartyTypesLink;
                    $newLink->uuid = (string) Str::ulid();
                    $newLink->third_party_id = $thirdPartyId;
                    $newLink->third_party_type_id = $tipoId;
                    $newLink->created_by = $actorUuid;
                    $newLink->updated_by = $actorUuid;
                    $newLink->created_at = $now;
                    $newLink->updated_at = $now;
                    $newLink->deleted_at = null;
                    $newLink->save();
                }
            }

            // Marcar como eliminados los vínculos que YA NO están en el array recibido (pero que actualmente están activos)
            foreach ($currentLinks as $link) {
                $tipoId = (int) $link->third_party_type_id;
                if (is_null($link->deleted_at) && ! in_array($tipoId, $newTipoIds, true)) {
                    // Está activo y no debería estarlo → eliminarlo
                    $link->deleted_at = $now;
                    $link->updated_by = $actorUuid;
                    $link->updated_at = $now;
                    $link->save();
                }
            }
        });
    }

    private function toDomain(ThirdPartyTypesLink $m): ThirdPartyTypesLinkEntity
    {
        return new ThirdPartyTypesLinkEntity(
            id: (int) $m->id,
            uuid: $m->uuid,
            thirdPartyId: $m->third_party_id,
            thirdPartyTypeId: $m->third_party_type_id,
            createdBy: (string) $m->created_by,
            updatedBy: (string) $m->updated_by,
            createdAt: new \DateTimeImmutable($m->created_at?->toAtomString() ?? 'now'),
            updatedAt: new \DateTimeImmutable($m->updated_at?->toAtomString() ?? 'now'),
            deletedAt: $m->deleted_at ? new \DateTimeImmutable($m->deleted_at->toAtomString()) : null
        );
    }

    private function tenantDatabaseConnection(): string
    {
        return (string) config('database.tenant_connection', 'tenant');
    }

    public function thirdPartyIdsWithTypeCode(string $typeCode): array
    {
        return ThirdPartyTypesLink::query()
            ->join('shd_third_party_types as tpt', static function ($join): void {
                $join->on('tpt.id', '=', 'shd_third_party_type_links.third_party_type_id')->whereNull('tpt.deleted_at');
            })
            ->where('tpt.code', $typeCode)
            ->pluck('shd_third_party_type_links.third_party_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function typeIdsOf(int $thirdPartyId): array
    {
        return ThirdPartyTypesLink::query()
            ->where('third_party_id', $thirdPartyId)
            ->pluck('third_party_type_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function typeDescriptionsByThirdParty(array $thirdPartyIds): array
    {
        if ($thirdPartyIds === []) {
            return [];
        }

        $rows = ThirdPartyTypesLink::query()
            ->join('shd_third_party_types as tpt', static function ($join): void {
                $join->on('tpt.id', '=', 'shd_third_party_type_links.third_party_type_id')->whereNull('tpt.deleted_at');
            })
            ->whereIn('shd_third_party_type_links.third_party_id', $thirdPartyIds)
            ->orderBy('tpt.description')
            ->get(['shd_third_party_type_links.third_party_id', 'tpt.description']);

        $types = [];
        foreach ($rows as $row) {
            $types[(int) $row->third_party_id][] = (string) $row->description;
        }

        return $types;
    }
}
