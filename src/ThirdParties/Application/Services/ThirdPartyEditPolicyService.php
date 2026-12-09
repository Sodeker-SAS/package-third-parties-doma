<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

final class ThirdPartyEditPolicyService
{
    public function __construct(private iterable $thirdPartyEditBlockerContracts) {}

    public function canEditIdentification(int $thirdPartyId): bool
    {
        foreach ($this->thirdPartyEditBlockerContracts as $contract) {
            if ($contract->hasBlockingReferences($thirdPartyId)) {
                return false;
            }
        }

        return true;
    }
}
