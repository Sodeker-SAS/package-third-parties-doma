<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\DeleteThirdPartyAttachmentHandler;
use Sodeker\ThirdParties\ThirdParties\Contracts\DeleteThirdPartyAttachmentContract;

final class DeleteThirdPartyAttachmentService implements DeleteThirdPartyAttachmentContract
{
    public function __construct(private readonly DeleteThirdPartyAttachmentHandler $handler) {}

    public function execute(int $thirdPartyId, string $attachmentUuid): void
    {
        $this->handler->handle(new DeleteThirdPartyAttachmentCommand(uuid: $attachmentUuid, thirdPartyId: $thirdPartyId));
    }
}
