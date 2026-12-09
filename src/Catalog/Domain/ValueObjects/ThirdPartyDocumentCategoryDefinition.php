<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\ValueObjects;

final readonly class ThirdPartyDocumentCategoryDefinition
{
    /** @param list<ThirdPartyDocumentTypeDefinition> $types solo los activos */
    public function __construct(
        public string $code,
        public string $name,
        public array $types,
    ) {}
}
