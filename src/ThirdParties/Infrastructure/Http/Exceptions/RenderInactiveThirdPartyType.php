<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InactiveThirdPartyTypeException;

/**
 * Respuesta de un tercero al que se le pidió un tipo inactivo: 422 con el mensaje
 * junto a los tipos (`thirdPartyTypesId`), igual en todas las apps y en todos los
 * formularios (Terceros, Colaborador y los módulos extensión). La registra el
 * provider del módulo en el manejador de excepciones de la app.
 */
final class RenderInactiveThirdPartyType
{
    public function __invoke(InactiveThirdPartyTypeException $e, Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => ['thirdPartyTypesId' => [$e->getMessage()]],
                'error_code' => 'THIRD_PARTY_TYPE_INACTIVE',
            ], 422);
        }

        return back()->withErrors(['thirdPartyTypesId' => $e->getMessage()]);
    }
}
