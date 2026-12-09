<?php

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

interface ThirdPartyAccountsListVoucherDetailsContract
{
    public function getAccountsIdsReferencesByThirdPartyId(int $thirdPartyId, int $accountingTypeId): array;
}
