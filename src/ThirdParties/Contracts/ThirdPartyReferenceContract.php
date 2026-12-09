<?php

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

interface ThirdPartyReferenceContract
{
    public function findReferencesByThirdPartyId(int $thirdPartyId): array;

    public function updateReferencesByThirdPartyId(int $thirdPartyId, int $destinationThirdPartyId): void;

    public function referenceKey(): string;
}
