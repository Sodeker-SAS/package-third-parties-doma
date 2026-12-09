<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class FindThirdPartyByUuidService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repository
    ) {}

    public function execute(string $uuid): ?ThirdPartyDTO
    {
        $thirdParty = $this->repository->findByUuid($uuid);

        return $thirdParty ? ThirdPartyDTO::fromDomain($thirdParty) : null;
    }
}
