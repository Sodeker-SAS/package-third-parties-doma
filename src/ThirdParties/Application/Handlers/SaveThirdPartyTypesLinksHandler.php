<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Support\Str;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyTypesLinksCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyTypesLinksDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyTypesLink;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;

final class SaveThirdPartyTypesLinksHandler
{
    public function __construct(private ThirdPartyTypesLinksRepositoryInterface $repo) {}

    public function handle(SaveThirdPartyTypesLinksCommand $command): ThirdPartyTypesLinksDTO
    {
        $uuid = (string) Str::ulid();
        $thirdPartyTypesLinks = ThirdPartyTypesLink::create(
            id: null,
            uuid: $uuid,
            thirdPartyId: $command->thirdPartyId,
            thirdPartyTypesId: $command->thirdPartyTypesId,
            createdAt: $command->createdAt,
            updatedAt: $command->updatedAt,
            createdBy: $command->createdBy,
            updatedBy: $command->updatedBy
        );

        $responseEntity = $this->repo->save($thirdPartyTypesLinks);

        return ThirdPartyTypesLinksDTO::fromDomain($responseEntity); // Devuelve el resultado del DTO al exterior
    }
}
