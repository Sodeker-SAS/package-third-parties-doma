<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyReferenceContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;

final class ThirdPartyAttachmentsReferenceService implements ThirdPartyReferenceContract
{
    public function __construct(
        private ThirdPartyAttachmentRepositoryInterface $repository
    ) {}

    public function referenceKey(): string
    {
        return 'third_party_attachments';
    }

    public function findReferencesByThirdPartyId(int $thirdPartyId): array
    {
        return $this->repository->findIdsByThirdPartyId($thirdPartyId);
    }

    public function updateReferencesByThirdPartyId(int $fromThirdPartyId, int $toThirdPartyId): void
    {
        $this->repository->reassignThirdParty($fromThirdPartyId, $toThirdPartyId);
    }
}
