<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

final class UnifyThirdPartiesCommand
{
    public function __construct(
        public array $thirdPartyIds,
        public int $actorId,
    ) {}
}
