<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

use Sodeker\Attachments\Domain\ValueObjects\AttachmentBinary;

/**
 * Guarda un adjunto del tercero. `file` es el contenido (en HTTP lo arma
 * `UploadedFileAttachmentFactory`); `kind`: `document`, `avatar` o `signature`. La
 * clasificación (`formCode`, `categoryCode`, `typeCode`) y las fechas
 * (`AAAA-MM-DD`) solo aplican a documentos.
 */
final readonly class SaveThirdPartyAttachmentCommand
{
    public function __construct(
        public int $thirdPartyId,
        public AttachmentBinary $file,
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
