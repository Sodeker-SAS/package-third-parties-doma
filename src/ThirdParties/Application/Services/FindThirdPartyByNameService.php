<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

class FindThirdPartyByNameService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repository
    ) {}

    public function execute(string $name): ?int
    {
        $thirdParties = $this->repository->list();

        foreach ($thirdParties as $thirdParty) {
            // Buscar por search_name o full_name
            if (
                strcasecmp($thirdParty->searchName(), $name) === 0 ||
                strcasecmp($thirdParty->fullName() ?? '', $name) === 0
            ) {
                return $thirdParty->id();
            }
        }

        return null;
    }
}
