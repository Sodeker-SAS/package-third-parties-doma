<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/**
 * Contrato de listado de `shd_third_party_emails_links` al estilo DataBridge: un
 * módulo = un listado, con filtros por columna, búsqueda global y paginación
 * OPCIONAL.
 */
interface ThirdPartyEmailsLinksListRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $query  filtros + (opcional) page, per_page, match_any
     * @return array{success: bool, data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function list(array $query): array;
}
