<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Illuminate\Support\Str;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyTypesLink;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InactiveThirdPartyTypeException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyTypeAssignmentPolicy;

class SaveThirdPartyTypesLinksService
{
    public function __construct(
        private ThirdPartyTypesLinksRepositoryInterface $repo,
        private ThirdPartyTypeAssignmentPolicy $assignment,
    ) {}

    /**
     * Guarda los vínculos entre el tercero y sus tipos de tercero en la tabla third_party_types_links.
     *
     * Los tipos se agregan a un tercero que no los tenía: ninguno puede estar inactivo.
     *
     * @param  string|null  $createdBy  ULID del actor; se recibe desde el creador del tercero
     *                                  para no depender de Auth::user() (null en peticiones por API).
     *
     * @throws InactiveThirdPartyTypeException
     */
    public function execute(int $thirdPartyId, array $thirdPartyTypesId, ?string $createdBy = null): bool
    {
        $this->assignment->ensureAssignable($thirdPartyTypesId);

        $actorUuid = $createdBy ?? '1';
        $createdAt = new \DateTimeImmutable;
        $updatedAt = new \DateTimeImmutable;
        $createdBy = $actorUuid;
        $updatedBy = $actorUuid;

        $lastDto = null;

        foreach ($thirdPartyTypesId as $typeId) {
            $uuid = (string) Str::ulid();
            $entity = new ThirdPartyTypesLink(
                id: null,
                uuid: $uuid,
                thirdPartyId: $thirdPartyId,
                thirdPartyTypeId: $typeId,
                createdAt: $createdAt,
                updatedAt: $updatedAt,
                createdBy: $createdBy,
                updatedBy: $updatedBy
            );
            $lastDto = $this->repo->save($entity);
        }

        return true;
    }
}
