<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

/**
 * Guarda un adjunto del tercero ya subido al disco. `kind`: `document`, `avatar`
 * o `signature`; la clasificación (`formCode`, `categoryCode`, `typeCode`) y las
 * fechas (`AAAA-MM-DD`) solo aplican a documentos.
 */
final readonly class SaveThirdPartyAttachmentCommand
{
    public function __construct(
        public int $thirdPartyId,
        public string $name,
        public string $url,
        public float $size,
        public string $extension,
        public string $actorUuid,
        public string $kind = 'document',
        public ?string $formCode = null,
        public ?string $categoryCode = null,
        public ?string $typeCode = null,
        public ?string $description = null,
        public ?string $issuedAt = null,
        public ?string $expiresAt = null,
        public bool $isPrivate = false,
    ) {}
}
