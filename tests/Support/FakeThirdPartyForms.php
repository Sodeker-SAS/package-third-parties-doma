<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Tests\Support;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ResolvedThirdPartyFormsDTO;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;

/**
 * Formularios de los tipos de tercero en memoria: cada código de tipo exige una
 * lista de campos del catálogo. Varios tipos exigen la unión, como el real.
 */
final class FakeThirdPartyForms implements ResolveThirdPartyFormsContract
{
    /**
     * @param  array<string, list<string>>  $requiredByTypeCode  código del tipo => campos obligatorios
     */
    public function __construct(
        private readonly array $requiredByTypeCode = [],
    ) {}

    public function forTypes(array $typeIds): ResolvedThirdPartyFormsDTO
    {
        return new ResolvedThirdPartyFormsDTO([], []);
    }

    public function forTypeCodes(array $typeCodes): ResolvedThirdPartyFormsDTO
    {
        $required = [];
        foreach ($typeCodes as $code) {
            if (is_scalar($code)) {
                $required = [...$required, ...($this->requiredByTypeCode[(string) $code] ?? [])];
            }
        }

        return new ResolvedThirdPartyFormsDTO([], array_values(array_unique($required)));
    }
}
