<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\Services;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;
use Sodeker\ThirdParties\Catalog\Application\Support\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormDefinition;

final class ListApplicableThirdPartyFormsService implements ListApplicableThirdPartyFormsContract
{
    public function __construct(private readonly ThirdPartyCatalogSnapshot $catalog) {}

    public function execute(): array
    {
        return array_values(array_map(
            static fn (ThirdPartyFormDefinition $form): ThirdPartyFormDTO => ThirdPartyFormDTO::fromDomain($form),
            $this->catalog->applicableForms(),
        ));
    }
}
