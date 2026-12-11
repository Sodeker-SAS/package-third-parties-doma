<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\Attachments\Domain\Exceptions\AttachmentException;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InvalidThirdPartyAttachmentException;

/**
 * Guarda un adjunto del tercero (documento, foto o firma) por app y empresa con
 * `sodeker/laravel-attachments`. Para módulos que tienen su propia pantalla y usan
 * solo el backend del paquete. Ver README.md.
 */
interface SaveThirdPartyAttachmentContract
{
    /**
     * @throws AttachmentException archivo rechazado (tipo, peso) o fallo al escribirlo
     * @throws InvalidThirdPartyAttachmentException clasificación o fechas inválidas
     */
    public function execute(SaveThirdPartyAttachmentCommand $command): ThirdPartyAttachmentDTO;
}
