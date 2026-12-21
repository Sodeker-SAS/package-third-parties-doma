<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/**
 * Referencias al tercero en la empresa. Se pregunta solo por el tercero que el
 * usuario intenta eliminar, no al abrir el listado.
 */
interface ThirdPartyUsageRepositoryInterface
{
    /** ¿Otro registro de la empresa usa este tercero? Sus tablas propias y sus extensiones no cuentan. */
    public function isInUse(int $thirdPartyId): bool;

    /** Borrado lógico de los registros propios del tercero (tipos, correos, adjuntos, perfil tributario…). */
    public function softDeleteOwnRecords(int $thirdPartyId, \DateTimeInterface $at): void;
}
