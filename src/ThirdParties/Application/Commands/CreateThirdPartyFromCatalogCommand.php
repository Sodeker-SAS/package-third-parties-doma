<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

/**
 * @deprecated Contrato anterior de POST third-parties/create (un solo tercero).
 * Solo lo usa FileMaker mientras migra a POST third-parties/store.
 */
final class CreateThirdPartyFromCatalogCommand
{
    /**
     * @param  array<string, mixed>  $thirdPartyInput
     */
    public function __construct(
        public readonly array $thirdPartyInput,
        public readonly string $actorUuid,
    ) {}
}
