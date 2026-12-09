<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\GetThirdPartyEmailsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyEmailsLinksContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\EmailRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/**
 * Comportamiento unificado para resolver los correos de un tercero (relación
 * tercero <-> email <-> tipo). Reemplaza la lógica duplicada que vivía en los
 * controllers de ThirdParties y Company.
 */
final class GetThirdPartyEmailsService implements GetThirdPartyEmailsContract
{
    public function __construct(
        private readonly ListThirdPartyEmailsLinksContract $listThirdPartyEmailsLinksContract,
        private readonly EmailRepositoryInterface $emailsRepository,
        private readonly SharedCatalogRepositoryInterface $catalogs,
    ) {}

    public function execute(int $thirdPartyId): array
    {
        // Paso 1: Obtener las relaciones entre tercero, emails y sus tipos
        $thirdPartyEmailsLinks = $this->listThirdPartyEmailsLinksContract
            ->execute(filters: ['third_party_id' => $thirdPartyId])
            ->getData();

        // Sin vínculos no hay nada que consultar; se retornan las claves vacías
        // (evita el ['id' => []] que traería TODOS los emails/tipos).
        if (empty($thirdPartyEmailsLinks)) {
            return [
                'thirdPartyEmailsLinks' => [],
                'emails' => [],
                'emailTypes' => [],
            ];
        }

        // Paso 2: Extraer solo los emailId distintos (sin repetir)
        $emailsId = [];
        foreach ($thirdPartyEmailsLinks as $link) {
            if (isset($link['emailId']) && ! in_array($link['emailId'], $emailsId, true)) {
                $emailsId[] = $link['emailId'];
            }
        }

        // Paso 3: Extraer solo los emailTypesId distintos (sin repetir)
        $emailTypesId = [];
        foreach ($thirdPartyEmailsLinks as $link) {
            if (isset($link['emailTypeId']) && ! in_array($link['emailTypeId'], $emailTypesId, true)) {
                $emailTypesId[] = $link['emailTypeId'];
            }
        }

        // Paso 4 y 5: Obtener los emails y sus tipos
        $emails = $this->emailsRepository->byIds(array_map('intval', $emailsId));
        $emailTypes = $this->catalogs->emailTypesByIds(array_map('intval', $emailTypesId));

        return [
            'thirdPartyEmailsLinks' => $thirdPartyEmailsLinks,
            'emails' => $emails,
            'emailTypes' => $emailTypes,
        ];
    }
}
