<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxCatalogRepositoryInterface;

/** Busca actividades CIIU para el perfil tributario (`?q=`, como los demás selectores). Cada app monta la ruta con su pila. */
final class CiiuActivityController extends Controller
{
    public function search(Request $request, TaxCatalogRepositoryInterface $catalog): JsonResponse
    {
        $term = mb_substr(trim((string) $request->query('q', $request->query('search', ''))), 0, 100);

        return response()->json(['success' => true, 'data' => $catalog->searchCiiu($term)]);
    }
}
