<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Sodeker\ThirdParties\ThirdParties\Contracts\SearchThirdPartyOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\SearchThirdPartyOptionsRequest;

/**
 * Buscador de terceros para el autocompletar de DOMA (`?q=`): responde
 * `{ success, data: [{ id, name, identification }] }`. Cada app monta la ruta con
 * su pila y el permiso del módulo que la usa.
 */
final class ThirdPartySearchController extends Controller
{
    public function __construct(private readonly SearchThirdPartyOptionsContract $options) {}

    public function search(SearchThirdPartyOptionsRequest $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->options->search($request->term())]);
    }
}
