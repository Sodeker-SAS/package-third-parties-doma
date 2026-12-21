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
 *
 * Tipos:
 *  - El campo pide sus tipos con `?types[]=EPS` (códigos de tipo tercero).
 *  - La app puede fijar en la ruta los tipos que se pueden buscar:
 *    `->defaults('third_party_types', [BaseThirdPartyType::Eps->value, ...])`. Entonces
 *    el campo solo busca dentro de ellos (sin `types`, en todos ellos) y lo que pida
 *    fuera de ellos no se ofrece. El navegador nunca amplía lo que la ruta permite.
 *  - Sin tipos en la ruta ni en la petición, busca entre todos los terceros.
 */
final class ThirdPartySearchController extends Controller
{
    public function __construct(private readonly SearchThirdPartyOptionsContract $options) {}

    public function search(SearchThirdPartyOptionsRequest $request): JsonResponse
    {
        $requested = $request->typeCodes();
        $allowed = $request->allowedTypeCodes();

        $typeCodes = match (true) {
            $allowed === null => $requested,
            $requested === null => $allowed,
            default => array_values(array_intersect($requested, $allowed)),
        };

        return response()->json(['success' => true, 'data' => $this->options->search($request->term(), $typeCodes)]);
    }
}
