<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment as ThirdPartyAttachmentEntity;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyAttachmentKind;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\ThirdPartyAttachment;

final class EloquentThirdPartyAttachmentRepository implements ThirdPartyAttachmentRepositoryInterface
{
    public function save(ThirdPartyAttachmentEntity $p): ThirdPartyAttachmentEntity
    {
        $m = new ThirdPartyAttachment;
        $m->uuid = $p->uuid();
        $m->third_party_id = $p->thirdPartyId();
        $m->kind = $p->kind()->value;
        $m->form_code = $p->formCode();
        $m->category_code = $p->categoryCode();
        $m->type_code = $p->typeCode();
        $m->description = $p->description();
        $m->name = $p->name();
        $m->url = $p->url();
        $m->storage_location = $p->storageLocation();
        $m->storage_app = $p->storageApp();
        $m->size = $p->size();
        $m->extension = $p->extension();
        $m->issued_at = $p->issuedAt()?->format('Y-m-d');
        $m->expires_at = $p->expiresAt()?->format('Y-m-d');
        $m->is_private = $p->isPrivate() ? '1' : '0';
        $m->created_by = $p->createdBy();
        $m->updated_by = $p->updatedBy();
        $m->save();

        return $this->toDomain($m->refresh());
    }

    public function findAttachmentsByThirdPartyId(int $thirdPartyId): array
    {
        $items = ThirdPartyAttachment::where('third_party_id', $thirdPartyId)
            ->orderBy('id')
            ->get()
            ->map(fn (ThirdPartyAttachment $item) => $this->toDomain($item))
            ->all();

        return [
            'data' => $items,
            'total' => count($items),
        ];
    }

    public function findActiveByKind(int $thirdPartyId, ThirdPartyAttachmentKind $kind): ?ThirdPartyAttachmentEntity
    {
        $m = ThirdPartyAttachment::where('third_party_id', $thirdPartyId)
            ->where('kind', $kind->value)
            ->latest('id')
            ->first();

        return $m ? $this->toDomain($m) : null;
    }

    public function retireActiveByKind(int $thirdPartyId, ThirdPartyAttachmentKind $kind): void
    {
        ThirdPartyAttachment::where('third_party_id', $thirdPartyId)
            ->where('kind', $kind->value)
            ->get()
            ->each(static fn (ThirdPartyAttachment $m) => $m->delete());
    }

    public function delete(string $uuid, ?int $thirdPartyId = null): void
    {
        ThirdPartyAttachment::where('uuid', $uuid)
            ->when($thirdPartyId !== null, static fn ($q) => $q->where('third_party_id', $thirdPartyId))
            ->first()
            ?->delete();
    }

    public function findIdsByThirdPartyId(int $thirdPartyId): array
    {
        return ThirdPartyAttachment::where('third_party_id', $thirdPartyId)->pluck('id')->map(static fn ($id) => (int) $id)->all();
    }

    public function reassignThirdParty(int $fromThirdPartyId, int $toThirdPartyId): void
    {
        ThirdPartyAttachment::where('third_party_id', $fromThirdPartyId)->update(['third_party_id' => $toThirdPartyId]);
    }

    private function toDomain(ThirdPartyAttachment $m): ThirdPartyAttachmentEntity
    {
        return new ThirdPartyAttachmentEntity(
            id: (int) $m->id,
            uuid: (string) $m->uuid,
            thirdPartyId: (int) $m->third_party_id,
            kind: ThirdPartyAttachmentKind::fromNullable($m->kind),
            formCode: $m->form_code,
            categoryCode: $m->category_code,
            typeCode: $m->type_code,
            description: $m->description,
            name: (string) $m->name,
            url: (string) $m->url,
            storageLocation: $m->storage_location,
            storageApp: $m->storage_app,
            size: (float) $m->size,
            extension: (string) $m->extension,
            issuedAt: $m->issued_at ? \DateTimeImmutable::createFromInterface($m->issued_at) : null,
            expiresAt: $m->expires_at ? \DateTimeImmutable::createFromInterface($m->expires_at) : null,
            isPrivate: (string) $m->is_private === '1',
            createdBy: $m->created_by,
            updatedBy: $m->updated_by,
            createdAt: $m->created_at ? \DateTimeImmutable::createFromInterface($m->created_at) : new \DateTimeImmutable,
            updatedAt: $m->updated_at ? \DateTimeImmutable::createFromInterface($m->updated_at) : new \DateTimeImmutable,
            deletedAt: $m->deleted_at ? \DateTimeImmutable::createFromInterface($m->deleted_at) : null,
        );
    }
}
