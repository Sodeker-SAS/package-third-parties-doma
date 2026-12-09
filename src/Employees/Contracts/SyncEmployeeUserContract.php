<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Contracts;

/**
 * Puerto hacia el usuario DOMA del empleado: cada app lo implementa con su
 * servicio de usuarios (Iris con su sincronización, Suite con el suyo). Se llama
 * después de guardar al empleado y su fallo no revierte nada.
 */
interface SyncEmployeeUserContract
{
    public function sync(int $thirdPartyId, string $actorUuid): void;
}
