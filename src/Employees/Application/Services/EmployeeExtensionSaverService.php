<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Employees\Application\Handlers\SaveEmployeeExtensionHandler;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionSaverContract;

/** Implementa el punto de extensión del tercero para el formulario `employees`. */
final class EmployeeExtensionSaverService implements ThirdPartyExtensionSaverContract
{
    public const FORM_CODE = 'employees';

    public function __construct(private SaveEmployeeExtensionHandler $handler) {}

    public function formCode(): string
    {
        return self::FORM_CODE;
    }

    public function save(int $thirdPartyId, array $payload, array $requiredFields, string $actorUuid, ?int $actorUserId): void
    {
        $this->handler->handle($thirdPartyId, $payload, $requiredFields, $actorUuid, $actorUserId);
    }
}
