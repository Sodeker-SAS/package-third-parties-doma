<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyAttachmentKind;

/** Persistencia de los adjuntos del tercero (`shd_third_party_attachments`). */
interface ThirdPartyAttachmentRepositoryInterface
{
    public function save(ThirdPartyAttachment $p): ThirdPartyAttachment;

    /** @return array{data: list<ThirdPartyAttachment>, total: int} */
    public function findAttachmentsByThirdPartyId(int $thirdPartyId): array;

    /** La foto o la firma activa del tercero. */
    public function findActiveByKind(int $thirdPartyId, ThirdPartyAttachmentKind $kind): ?ThirdPartyAttachment;

    /** Retira (borrado lógico) la foto o la firma activa del tercero. */
    public function retireActiveByKind(int $thirdPartyId, ThirdPartyAttachmentKind $kind): void;

    /** Borra un adjunto del tercero; uno de otro tercero no se toca. */
    public function delete(string $uuid, ?int $thirdPartyId = null): void;

    /** @return list<int> */
    public function findIdsByThirdPartyId(int $thirdPartyId): array;

    public function reassignThirdParty(int $fromThirdPartyId, int $toThirdPartyId): void;
}
