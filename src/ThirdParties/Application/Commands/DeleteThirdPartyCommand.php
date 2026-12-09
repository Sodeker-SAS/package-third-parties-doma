<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

final class DeleteThirdPartyCommand
{
    public function __construct(
        public int $id
    ) {}
}
