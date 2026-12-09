<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxProfileAuditLogRepositoryInterface;

final class QueryTaxProfileAuditLogRepository implements TaxProfileAuditLogRepositoryInterface
{
    public function __construct(private string $connection) {}

    public function record(int $thirdPartyId, string $entityType, string $entityUuid, string $action, ?array $oldValues, ?array $newValues, string $actorUuid): void
    {
        DB::connection($this->connection)->table('shd_third_party_tax_audit_logs')->insert([
            'uuid' => (string) Str::ulid(),
            'third_party_id' => $thirdPartyId,
            'entity_type' => $entityType,
            'entity_uuid' => $entityUuid,
            'action' => $action,
            'old_values' => $oldValues === null ? null : json_encode($oldValues, JSON_UNESCAPED_UNICODE),
            'new_values' => $newValues === null ? null : json_encode($newValues, JSON_UNESCAPED_UNICODE),
            'performed_by' => $actorUuid,
            'created_at' => now(),
        ]);
    }

    public function history(int $thirdPartyId, int $limit = 200): array
    {
        return DB::connection($this->connection)->table('shd_third_party_tax_audit_logs')
            ->where('third_party_id', $thirdPartyId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(static fn (object $row): array => [
                'entityType' => (string) $row->entity_type,
                'entityUuid' => (string) $row->entity_uuid,
                'action' => (string) $row->action,
                'oldValues' => $row->old_values ? json_decode((string) $row->old_values, true) : null,
                'newValues' => $row->new_values ? json_decode((string) $row->new_values, true) : null,
                'performedBy' => (string) $row->performed_by,
                'createdAt' => (string) $row->created_at,
            ])
            ->all();
    }
}
