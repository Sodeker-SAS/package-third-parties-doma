<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class FindThirdPartyByIdentificationService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repository
    ) {}

    public function execute(string $identificationNumber): ?ThirdParty
    {
        return $this->repository->findByIdentificationNumber($identificationNumber);
    }
}
