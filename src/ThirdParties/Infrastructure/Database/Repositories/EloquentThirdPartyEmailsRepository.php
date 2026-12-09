<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyEmail as ThirdPartyEmailEntity;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyEmailsRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\ThirdPartyEmail;

final class EloquentThirdPartyEmailsRepository implements ThirdPartyEmailsRepositoryInterface
{
    public function save(ThirdPartyEmailEntity $p): ThirdPartyEmailEntity
    {
        return DB::connection($this->tenantDatabaseConnection())->transaction(function () use ($p) {
            $m = new ThirdPartyEmail;
            $m->uuid = $p->uuid();
            $m->third_party_id = $p->thirdPartyId();
            $m->description = $p->description();
            $m->email = $p->email();
            $m->status = $p->status();
            $m->created_by = $p->createdBy();
            $m->updated_by = $p->updatedBy();
            $m->created_at = now();
            $m->updated_at = now();
            $m->save();

            $m->refresh();

            return $this->toDomain($m);
        });
    }

    private function toDomain(ThirdPartyEmail $m): ThirdPartyEmailEntity
    {
        return new ThirdPartyEmailEntity(
            id: (int) $m->id,
            uuid: $m->uuid,
            thirdPartyId: (int) $m->third_party_id,
            description: $m->description,
            email: $m->email,
            status: (string) $m->status,
            createdBy: (string) $m->created_by,
            updatedBy: (string) $m->updated_by,
            createdAt: new \DateTimeImmutable($m->created_at?->toAtomString() ?? 'now'),
            updatedAt: new \DateTimeImmutable($m->updated_at?->toAtomString() ?? 'now'),
            deletedAt: $m->deleted_at ? new \DateTimeImmutable($m->deleted_at->toAtomString()) : null,
        );
    }

    private function tenantDatabaseConnection(): string
    {
        return (string) config('database.tenant_connection', 'tenant');
    }
}
