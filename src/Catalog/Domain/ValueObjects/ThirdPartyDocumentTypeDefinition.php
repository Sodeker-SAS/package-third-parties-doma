<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\ValueObjects;

final readonly class ThirdPartyDocumentTypeDefinition
{
    public function __construct(
        public string $code,
        public string $name,
        public bool $hasExpiration,
    ) {}
}
