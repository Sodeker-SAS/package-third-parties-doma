<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Illuminate\Support\Facades\Auth;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InactiveThirdPartyTypeException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyTypeAssignmentPolicy;

class UpdateThirdPartyTypesLinksService
{
    public function __construct(
        private ThirdPartyTypesLinksRepositoryInterface $repo,
        private ThirdPartyTypeAssignmentPolicy $assignment,
    ) {}

    /**
     * Actualiza los vínculos entre el tercero y sus tipos de tercero en la tabla third_party_types_links.
     * Conserva los tipos que ya tenía aunque estén inactivos; uno inactivo que no tenía no se agrega.
     *
     * @throws InactiveThirdPartyTypeException
     */
    public function execute(int $thirdPartyId, array $thirdPartyTypesId): bool
    {
        $this->assignment->ensureAssignable($thirdPartyTypesId, $this->repo->typeIdsOf($thirdPartyId));

        $user = Auth::user();   // devuelve el usuario autenticado por si luego se requiere algo aparte del id
        $actorUuid = $user->uuid;

        // Llamar al repositorio pasando un objeto/array con thirdPartyId, thirdPartyTypesId y actorUuid
        $payload = [
            'thirdPartyId' => $thirdPartyId,
            'thirdPartyTypesId' => $thirdPartyTypesId,
            'actorUuid' => $actorUuid,
        ];
        $this->repo->update($payload);

        return true;
    }
}
