<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class FindThirdPartyByIdService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repository
    ) {}

    public function execute(?int $id): ?ThirdPartyDTO
    {
        $thirdParty = $this->repository->findById($id);

        return $thirdParty ? ThirdPartyDTO::fromDomain($thirdParty) : null;
    }
}
