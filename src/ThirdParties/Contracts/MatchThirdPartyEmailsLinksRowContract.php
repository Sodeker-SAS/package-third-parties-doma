<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Post-filtra las filas devueltas por ListThirdPartyEmailsLinksContract::execute()->getData()
 * localizando la primera cuyo campo coincide EXACTAMENTE con el valor esperado.
 *
 * Los filtros de texto del listado usan coincidencia parcial (ILIKE), por lo
 * que execute() puede devolver varias filas; este contrato resuelve la fila
 * exacta por clave de negocio, o null si ninguna coincide.
 */
interface MatchThirdPartyEmailsLinksRowContract
{
    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>|null
     */
    public function matchByField(array $rows, string $field, mixed $expectedValue): ?array;
}
