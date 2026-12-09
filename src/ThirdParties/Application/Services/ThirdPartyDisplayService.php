<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDisplayDTO;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyDisplayContract;

final class ThirdPartyDisplayService implements ThirdPartyDisplayContract
{
    public function __construct(
        private FindThirdPartyByIdService $findThirdPartyById,
    ) {}

    public function findById(int $thirdPartyId): ?ThirdPartyDisplayDTO
    {
        $dto = $this->findThirdPartyById->execute($thirdPartyId);
        if ($dto === null) {
            return null;
        }

        return new ThirdPartyDisplayDTO(
            fullName: $this->resolveDisplayName($dto),
            identificationNumber: $dto->identificationNumber,
            uuid: $dto->uuid,
        );
    }

    private function resolveDisplayName(ThirdPartyDTO $dto): string
    {
        $full = $dto->fullName;
        if ($full !== null && trim($full) !== '') {
            return $full;
        }
        $company = $dto->companyName;
        if ($company !== null && trim($company) !== '') {
            return $company;
        }

        return $dto->searchName;
    }
}
