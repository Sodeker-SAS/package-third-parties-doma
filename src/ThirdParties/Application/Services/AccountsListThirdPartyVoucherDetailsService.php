<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

final class AccountsListThirdPartyVoucherDetailsService
{
    public function __construct(
        private iterable $contracts,
    ) {}

    public function execute(int $thirdPartyId, int $accountingTypeId): array
    {
        foreach ($this->contracts as $contract) {
            $accountsIds = $contract->getAccountsIdsReferencesByThirdPartyId($thirdPartyId, $accountingTypeId);
            if (! empty($accountsIds)) {
                return $accountsIds;
            }
        }

        return [];
    }
}
