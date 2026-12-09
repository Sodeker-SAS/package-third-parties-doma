<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentCollectionDTO;                     // No depende de controladores, ni de Eloquent, ni de Laravel directamente.
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;

final class GetThirdPartyAttachmentsByThirdPartyIdHandler
{
    public function __construct(private ThirdPartyAttachmentRepositoryInterface $repo) {}

    public function handle(int $thirdPartyId): ThirdPartyAttachmentCollectionDTO
    {
        $result = $this->repo->findAttachmentsByThirdPartyId($thirdPartyId);

        return ThirdPartyAttachmentCollectionDTO::fromDomain($result['data'], $result['total']);
    }
}
