<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Employees\Contracts\SyncEmployeeUserContract;

/** Sin servicio de usuarios en la app: no sincroniza nada. */
final class NullSyncEmployeeUserService implements SyncEmployeeUserContract
{
    public function sync(int $thirdPartyId, string $actorUuid): void {}
}
