<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\Services;

use Sodeker\ThirdParties\Catalog\Application\Support\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesForModuleContract;

final class ListThirdPartyTypesForModuleService implements ListThirdPartyTypesForModuleContract
{
    public function __construct(private readonly ThirdPartyCatalogSnapshot $catalog) {}

    public function execute(string $moduleCode, bool $onlyActive = true): array
    {
        $ids = [];
        foreach ($this->catalog->types() as $type) {
            if (($type->active || ! $onlyActive) && $type->isUsedBy($moduleCode)) {
                $ids[] = $type->id;
            }
        }

        return $ids;
    }
}
