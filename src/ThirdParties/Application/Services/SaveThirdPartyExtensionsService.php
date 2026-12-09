<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyExtensionsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionSaverContract;

final class SaveThirdPartyExtensionsService implements SaveThirdPartyExtensionsContract
{
    /** @var array<string, ThirdPartyExtensionSaverContract> */
    private array $savers = [];

    /** @param iterable<ThirdPartyExtensionSaverContract> $savers */
    public function __construct(
        private ResolveThirdPartyFormsContract $resolveForms,
        iterable $savers,
    ) {
        foreach ($savers as $saver) {
            $this->savers[$saver->formCode()] = $saver;
        }
    }

    public function save(int $thirdPartyId, array $thirdPartyTypeIds, array $extensions, string $actorUuid, ?int $actorUserId): void
    {
        if ($extensions === []) {
            return;
        }

        $resolved = $this->resolveForms->forTypes($thirdPartyTypeIds);

        foreach ($extensions as $formCode => $payload) {
            $saver = $this->savers[(string) $formCode] ?? null;
            if ($saver === null || ! is_array($payload) || ! $resolved->hasForm((string) $formCode)) {
                continue;
            }
            $saver->save($thirdPartyId, $payload, $resolved->requiredFields, $actorUuid, $actorUserId);
        }
    }
}
