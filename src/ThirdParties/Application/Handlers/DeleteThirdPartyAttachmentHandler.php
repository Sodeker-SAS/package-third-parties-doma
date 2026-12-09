<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;

final class DeleteThirdPartyAttachmentHandler
{
    public function __construct(private ThirdPartyAttachmentRepositoryInterface $repo) {}

    public function handle(DeleteThirdPartyAttachmentCommand $c): void
    {
        $this->repo->delete($c->uuid, $c->thirdPartyId);
    }
}
