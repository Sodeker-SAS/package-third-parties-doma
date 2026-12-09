<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class RefreshThirdPartiesService
{
    public function __construct(private ThirdPartyRepositoryInterface $thirdPartyRepository) {}

    public function execute(array $uuids): ThirdPartyCollectionDTO
    {
        $result = $this->thirdPartyRepository->refresh($uuids);

        return ThirdPartyCollectionDTO::fromDomain(
            entities: $result,
            total: count($result),
        );
    }
}
