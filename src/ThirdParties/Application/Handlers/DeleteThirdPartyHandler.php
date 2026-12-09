<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyInUseException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyUsageRepositoryInterface;

/**
 * Elimina (borrado lógico) un tercero que nadie usa. Si otro registro de la
 * empresa lo referencia, no se elimina: se puede inactivar.
 */
final class DeleteThirdPartyHandler
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repo,
        private ThirdPartyUsageRepositoryInterface $usage,
    ) {}

    public function handle(DeleteThirdPartyCommand $c): void
    {
        if ($this->usage->isInUse($c->id)) {
            throw ThirdPartyInUseException::cannotDelete();
        }

        $this->repo->delete($c->id);
    }
}
