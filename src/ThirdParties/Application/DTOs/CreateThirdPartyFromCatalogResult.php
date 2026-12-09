<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

/**
 * @deprecated Contrato anterior de POST third-parties/create (un solo tercero).
 * Solo lo usa FileMaker mientras migra a POST third-parties/store.
 */
final class CreateThirdPartyFromCatalogResult
{
    /**
     * @param  list<string>  $errors
     * @param  list<string>  $notices  qué cambió al adaptar el cuerpo anterior (AdaptLegacyThirdPartyPayloadService)
     */
    public function __construct(
        public readonly bool $success,
        public readonly array $errors = [],
        public readonly ?ThirdPartyDTO $thirdParty = null,
        public readonly array $notices = [],
    ) {}
}
