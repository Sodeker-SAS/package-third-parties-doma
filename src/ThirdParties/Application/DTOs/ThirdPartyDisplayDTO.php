<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

final class ThirdPartyDisplayDTO
{
    public function __construct(
        public string $fullName,
        public string $identificationNumber,
        public string $uuid,
    ) {}
}
