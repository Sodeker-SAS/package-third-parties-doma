<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

interface ThirdPartyIdResolverContract
{
    public function findIdByIdentification(string $identification): ?int;
}
