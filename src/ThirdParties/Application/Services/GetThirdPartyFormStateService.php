<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\TaxProfiles\Contracts\GetThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\GetThirdPartyEmailsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;

/**
 * Estado guardado de un tercero con la forma del formulario web: los campos
 * de la raíz, `addressData`, `emails` (vínculos actuales) y `taxProfile`.
 * Contra él se decide qué tiene ya el tercero y qué se conserva al guardar.
 */
final class GetThirdPartyFormStateService
{
    public function __construct(
        private FindThirdPartyByIdService $find,
        private ThirdPartyAddressRepositoryInterface $addresses,
        private GetThirdPartyEmailsContract $emails,
        private GetThirdPartyTaxProfileContract $taxProfiles,
    ) {}

    /** @return array<string, mixed>|null */
    public function execute(int $thirdPartyId): ?array
    {
        $thirdParty = $this->find->execute($thirdPartyId)?->toArray();
        if ($thirdParty === null) {
            return null;
        }

        $taxRegimeTypeId = $thirdParty['taxRegimeTypeId'] ?? [];

        return [
            ...$thirdParty,
            'taxRegimeTypeId' => is_array($taxRegimeTypeId) ? $taxRegimeTypeId : array_filter([$taxRegimeTypeId]),
            'addressData' => $this->addresses->findPayload($thirdPartyId),
            'emails' => array_values((array) ($this->emails->execute($thirdPartyId)['thirdPartyEmailsLinks'] ?? [])),
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toFormState(),
        ];
    }
}
