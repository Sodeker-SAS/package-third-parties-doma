<?php

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

interface ThirdPartyVoucherDetailsContract
{
    public function findReferencesByTPIdAndAccountIds(int $thirdPartyId, ?array $accountIds, ?string $startDate, ?string $endDate): array;

    public function updateReferencesByTPIdAndAccountIds(int $thirdPartyId, array $rowIds, ?array $dataBalances): void;

    public function referenceKey(): string;
}
