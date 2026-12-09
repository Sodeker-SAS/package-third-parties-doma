<?php

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

interface ThirdPartyEditBlockerContract
{
    public function hasBlockingReferences(int $thirdPartyId): bool;
}
