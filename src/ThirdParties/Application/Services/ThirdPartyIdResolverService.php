<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyIdResolverContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class ThirdPartyIdResolverService implements ThirdPartyIdResolverContract
{
    public function __construct(private ThirdPartyRepositoryInterface $repository) {}

    public function findIdByIdentification(string $identification): ?int
    {
        $thirdParty = $this->repository->findByIdentificationNumber($identification);

        return $thirdParty?->id();
    }
}
