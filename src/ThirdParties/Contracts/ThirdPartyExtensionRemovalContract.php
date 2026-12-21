<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Punto de extensión: una extensión del tercero (p. ej. `employees`) al eliminar el
 * tercero. Su tabla no cuenta como uso del tercero; lo que cuenta es que otro registro
 * use sus datos (contratos, nómina…). Si nadie los usa, se borra lógicamente con el
 * tercero, en la misma transacción. Cada módulo de extensión lo implementa y lo
 * registra con `tag(..., ThirdPartyExtensionRemovalContract::class)`; su tabla va en
 * `doma-third-parties.usage.extension_tables`.
 */
interface ThirdPartyExtensionRemovalContract
{
    /** ¿Otro registro usa los datos de la extensión de este tercero? */
    public function isInUse(int $thirdPartyId): bool;

    /** Borra lógicamente la extensión del tercero y sus datos propios. */
    public function softDelete(int $thirdPartyId, \DateTimeInterface $at): void;
}
