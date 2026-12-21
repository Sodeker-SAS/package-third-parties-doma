<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\Services;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyTypeDTO;
use Sodeker\ThirdParties\Catalog\Application\Support\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesWithFormsContract;

final class ListThirdPartyTypesWithFormsService implements ListThirdPartyTypesWithFormsContract
{
    public function __construct(private readonly ThirdPartyCatalogSnapshot $catalog) {}

    public function execute(bool $onlyActive = true): array
    {
        $applicable = $this->catalog->applicableForms();
        $types = [];

        foreach ($this->catalog->types() as $type) {
            if ($onlyActive && ! $type->active) {
                continue;
            }

            $forms = array_values(array_filter($type->formCodes(), static fn (string $code): bool => isset($applicable[$code])));

            $types[] = new ThirdPartyTypeDTO(
                id: $type->id,
                code: $type->code,
                description: $type->description,
                active: $type->active,
                forms: $forms,
                requiredFields: $this->catalog->resolver()->requiredFields(array_intersect_key($applicable, array_flip($forms)), [$type]),
                modules: $type->moduleCodes,
                isBase: $type->isBase,
            );
        }

        return $types;
    }
}
