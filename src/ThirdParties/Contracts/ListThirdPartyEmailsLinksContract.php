<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyEmailsLinksListDTO;

/**
 * Caso de uso: listar shd_third_party_emails_links del tenant (relación tercero
 * <-> email <-> tipo de email), filtrable y con paginación OPCIONAL. Sin paginar
 * -> se devuelven todos.
 *
 * A diferencia de DataBridge NO recibe $listing: el módulo dueño ES el listado.
 *
 * @see README.md en este directorio
 */
interface ListThirdPartyEmailsLinksContract
{
    /**
     * @param  array<string, mixed>|null  $filters  Columnas, 'search' y opcionalmente page/per_page
     * @param  bool  $matchAny  false (AND, por defecto) exige todas las columnas; true (OR) basta con una
     */
    public function execute(?array $filters = null, bool $matchAny = false): ThirdPartyEmailsLinksListDTO;
}
