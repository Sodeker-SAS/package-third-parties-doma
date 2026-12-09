<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

/** Borra (borrado lógico) un adjunto; con `thirdPartyId`, solo si es de ese tercero. */
final readonly class DeleteThirdPartyAttachmentCommand
{
    public function __construct(
        public string $uuid,
        public ?int $thirdPartyId = null,
    ) {}
}
