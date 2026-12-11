<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\Handlers\GetThirdPartyAttachmentsByThirdPartyIdHandler;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyAttachmentsContract;

final class ListThirdPartyAttachmentsService implements ListThirdPartyAttachmentsContract
{
    public function __construct(private readonly GetThirdPartyAttachmentsByThirdPartyIdHandler $handler) {}

    public function execute(int $thirdPartyId): array
    {
        return array_values($this->handler->handle($thirdPartyId)->items);
    }
}
