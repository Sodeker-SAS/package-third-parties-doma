<?php

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

interface ThirdPartyAccountReceivablesContract
{
    public function findReferencesByTPIdAndDateRange(int $thirdPartyId, ?string $startDate, ?string $endDate): array;

    public function updateReferencesByTPIdAndDateRange(int $thirdPartyId, array $rowIds): void;

    public function referenceKey(): string;
}
