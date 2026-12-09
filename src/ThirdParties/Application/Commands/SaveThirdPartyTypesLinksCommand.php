<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

final class SaveThirdPartyTypesLinksCommand
{
    public function __construct(
        public int $thirdPartyId,
        public array $thirdPartyTypesId,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
        public string $createdBy,
        public string $updatedBy,
    ) {}
}
