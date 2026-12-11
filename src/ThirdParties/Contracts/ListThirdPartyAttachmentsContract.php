<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentDTO;

/** Adjuntos vigentes del tercero, cada uno con la dirección para verlo. Ver README.md. */
interface ListThirdPartyAttachmentsContract
{
    /** @return list<ThirdPartyAttachmentDTO> */
    public function execute(int $thirdPartyId): array;
}
