<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Repositories;

/** Bitácora del perfil tributario (solo inserción). */
interface TaxProfileAuditLogRepositoryInterface
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(int $thirdPartyId, string $entityType, string $entityUuid, string $action, ?array $oldValues, ?array $newValues, string $actorUuid): void;

    /** @return list<array{entityType: string, entityUuid: string, action: string, oldValues: ?array, newValues: ?array, performedBy: string, createdAt: string}> */
    public function history(int $thirdPartyId, int $limit = 200): array;
}
