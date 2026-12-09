<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyFormCatalogsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

final class ListThirdPartyFormCatalogsService implements ListThirdPartyFormCatalogsContract
{
    public function __construct(private SharedCatalogRepositoryInterface $catalogs) {}

    public function execute(): array
    {
        return $this->catalogs->formCatalogs();
    }
}
