<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

/**
 * Caso de uso unificado: dados un tercero, resolver sus correos junto con la
 * relación (tercero <-> email <-> tipo) y los tipos involucrados, listos para
 * mostrarse. Un mismo correo puede venir asociado a varios tipos.
 *
 * Si el tercero no tiene vínculos se devuelven las tres claves como arreglos
 * vacíos (nunca se consulta con `id` vacío, que traería todos los registros).
 */
interface GetThirdPartyEmailsContract
{
    /**
     * @return array{
     *     thirdPartyEmailsLinks: list<array<string, mixed>>,
     *     emails: list<array<string, mixed>>,
     *     emailTypes: list<array<string, mixed>>
     * }
     */
    public function execute(int $thirdPartyId): array;
}
