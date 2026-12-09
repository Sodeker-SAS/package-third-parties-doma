<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Illuminate\Support\Facades\Auth;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;

class UpdateThirdPartyTypesLinksService
{
    public function __construct(
        private ThirdPartyTypesLinksRepositoryInterface $repo
    ) {}

    /**
     * Actualiza los vínculos entre el tercero y sus tipos de tercero en la tabla third_party_types_links.
     */
    public function execute(int $thirdPartyId, array $thirdPartyTypesId): bool
    {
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
