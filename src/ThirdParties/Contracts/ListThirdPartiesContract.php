<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Contracts;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartiesListDTO;

/**
 * Caso de uso: listar terceros (`shd_third_parties`) del tenant, filtrable y con
 * paginación OPCIONAL. Sin paginar -> se devuelven todos.
 *
 * Réplica del listado de terceros de DataBridge (SAT): mismos filtros por
 * columna, búsqueda global sobre `search_name`, filtro por tipo(s) de tercero
 * vía `third_party_type_id` y salida enriquecida (etiquetas de catálogo +
 * tipos/regímenes agregados) en `camelCase`.
 *
 * A diferencia de DataBridge NO recibe $listing: el módulo dueño ES el listado.
 *
 * @see README.md en este directorio
 */
interface ListThirdPartiesContract
{
    /**
     * @param  array<string, mixed>|null  $filters  Columnas, 'search', 'third_party_type_id' (int|array) y opcionalmente page/per_page
     * @param  bool  $matchAny  false (AND, por defecto) exige todas las columnas; true (OR) basta con una
     */
    public function execute(?array $filters = null, bool $matchAny = false): ThirdPartiesListDTO;
}
