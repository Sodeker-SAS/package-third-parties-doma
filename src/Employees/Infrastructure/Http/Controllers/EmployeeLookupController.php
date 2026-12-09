<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeCatalogRepositoryInterface;

/**
 * Búsqueda de centros de costos de la extensión Empleado (`?q=`), para el
 * autocompletar de DOMA: `{ success, data: [{ code, name }] }`. Los terceros (banco
 * y entidades) se buscan con `ThirdPartySearchController`. Cada app monta las rutas
 * con su pila.
 */
final class EmployeeLookupController extends Controller
{
    /** Mínimo de caracteres para buscar, como en el formulario de Iris. */
    private const MIN_CHARS = 2;

    public function costCenters(Request $request, EmployeeCatalogRepositoryInterface $catalog): JsonResponse
    {
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        return response()->json(['success' => true, 'data' => mb_strlen($term) < self::MIN_CHARS ? [] : $catalog->searchCostCenters($term)]);
    }
}
