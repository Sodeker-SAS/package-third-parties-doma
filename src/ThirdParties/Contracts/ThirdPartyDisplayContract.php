<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDisplayDTO;

interface ThirdPartyDisplayContract
{
    public function findById(int $thirdPartyId): ?ThirdPartyDisplayDTO;
}
