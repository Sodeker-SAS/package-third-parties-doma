<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\Services;

use Sodeker\ThirdParties\Catalog\Application\Support\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\Catalog\Contracts\ListContractedAppsContract;

final class ListContractedAppsService implements ListContractedAppsContract
{
    public function __construct(private readonly ThirdPartyCatalogSnapshot $catalog) {}

    public function execute(): array
    {
        return $this->catalog->contractedAppSlugs();
    }
}
