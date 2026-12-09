<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

final class PrepareThirdPartyFromCatalogResult
{
    /**
     * @param  list<string>  $errors
     * @param  array<string, mixed>|null  $prepared
     * @param  string|null  $identificationNumber  número normalizado como lo guarda Suite
     * @param  bool  $alreadyExists  ya hay un tercero activo con ese número (no se crea otro)
     * @param  string|null  $existingSearchName  search_name de ese tercero existente
     */
    public function __construct(
        public readonly bool $success,
        public readonly array $errors = [],
        public readonly ?array $prepared = null,
        public readonly ?string $identificationNumber = null,
        public readonly bool $alreadyExists = false,
        public readonly ?string $existingSearchName = null,
    ) {}
}
