<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;

final class QueryThirdPartyAddressRepository implements ThirdPartyAddressRepositoryInterface
{
    /** `addressable_type` de un tercero en `shd_addresses` (el mismo de Suite). */
    public const ADDRESSABLE_TYPE = 'third_parties';

    private const COLUMNS = ['city_id', 'type_of_street', 'street', 'has_number', 'number_1', 'number_2', 'additional_information', 'full_address', 'latitude', 'longitude'];

    public function __construct(private string $connection) {}

    public function findPayload(int $thirdPartyId): ?array
    {
        $row = DB::connection($this->connection)->table('shd_addresses')
            ->where('addressable_type', self::ADDRESSABLE_TYPE)
            ->where('addressable_id', $thirdPartyId)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first(self::COLUMNS);

        return $row ? (array) $row : null;
    }

    public function upsert(int $thirdPartyId, array $attributes, string $actorUuid): void
    {
        $values = array_intersect_key($attributes, array_flip(self::COLUMNS)) + ['status' => '1', 'updated_by' => $actorUuid, 'updated_at' => now()];
        $db = DB::connection($this->connection);
        $query = $db->table('shd_addresses')->where('addressable_type', self::ADDRESSABLE_TYPE)->where('addressable_id', $thirdPartyId)->whereNull('deleted_at');

        if ($query->exists()) {
            $query->update($values);

            return;
        }

        $db->table('shd_addresses')->insert($values + [
            'uuid' => (string) Str::ulid(),
            'addressable_type' => self::ADDRESSABLE_TYPE,
            'addressable_id' => $thirdPartyId,
            'created_by' => $actorUuid,
            'created_at' => now(),
        ]);
    }

    public function softDelete(int $thirdPartyId): void
    {
        DB::connection($this->connection)->table('shd_addresses')
            ->where('addressable_type', self::ADDRESSABLE_TYPE)
            ->where('addressable_id', $thirdPartyId)
            ->whereNull('deleted_at')
            ->update(['deleted_at' => now()]);
    }
}
