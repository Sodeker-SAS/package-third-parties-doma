<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\Services;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ResolvedThirdPartyFormsDTO;
use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;
use Sodeker\ThirdParties\Catalog\Application\Support\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormDefinition;

final class ResolveThirdPartyFormsService implements ResolveThirdPartyFormsContract
{
    public function __construct(private readonly ThirdPartyCatalogSnapshot $catalog) {}

    public function forTypes(array $typeIds): ResolvedThirdPartyFormsDTO
    {
        $types = $this->catalog->typesById($typeIds);
        $forms = $this->catalog->resolver()->formsOf($this->catalog->applicableForms(), $types);

        return new ResolvedThirdPartyFormsDTO(
            forms: array_values(array_map(
                static fn (ThirdPartyFormDefinition $form): ThirdPartyFormDTO => ThirdPartyFormDTO::fromDomain($form),
                $forms,
            )),
            requiredFields: $this->catalog->resolver()->requiredFields($forms, $types),
        );
    }

    public function forTypeCodes(array $typeCodes): ResolvedThirdPartyFormsDTO
    {
        $codes = [];
        foreach ($typeCodes as $code) {
            if (is_scalar($code) && trim((string) $code) !== '') {
                $codes[trim((string) $code)] = true;
            }
        }

        $typeIds = [];
        foreach ($this->catalog->types() as $type) {
            if (isset($codes[trim($type->code)])) {
                $typeIds[] = $type->id;
            }
        }

        return $this->forTypes($typeIds);
    }
}
