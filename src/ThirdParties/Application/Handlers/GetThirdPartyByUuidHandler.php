<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;                     // No depende de controladores, ni de Eloquent, ni de Laravel directamente.
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyNotFoundException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;  // Trabaja solo con interfaces y objetos de dominio → eso mantiene la arquitectura limpia.

final class GetThirdPartyByUuidHandler
{
    public function __construct(private ThirdPartyRepositoryInterface $repo) {}

    public function handle(string $uuid): ThirdPartyDTO
    {
        $thirdParty = $this->repo->findByUuid($uuid);
        if ($thirdParty === null) {
            throw ThirdPartyNotFoundException::withUuid($uuid);
        }

        return ThirdPartyDTO::fromDomain($thirdParty);
    }
}
