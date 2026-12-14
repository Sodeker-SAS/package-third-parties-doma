<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentDTO;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\SaveThirdPartyAttachmentHandler;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyAttachmentContract;

final class SaveThirdPartyAttachmentService implements SaveThirdPartyAttachmentContract
{
    public function __construct(private readonly SaveThirdPartyAttachmentHandler $handler) {}

    public function execute(SaveThirdPartyAttachmentCommand $command): ThirdPartyAttachmentDTO
    {
        return $this->handler->handle($command);
    }
}
