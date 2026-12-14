<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Quita un adjunto del tercero (borrado lógico de la fila; el archivo se conserva).
 * Solo quita el adjunto si es de ese tercero. Ver README.md.
 */
interface DeleteThirdPartyAttachmentContract
{
    public function execute(int $thirdPartyId, string $attachmentUuid): void;
}
