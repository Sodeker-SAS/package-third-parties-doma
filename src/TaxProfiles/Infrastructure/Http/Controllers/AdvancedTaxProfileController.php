<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\GetThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions\InvalidTaxProfileException;
use Sodeker\ThirdParties\TaxProfiles\Infrastructure\Http\Requests\SaveAdvancedTaxProfileRequest;

/**
 * Guarda la Configuración Avanzada del perfil tributario. Cada app monta la ruta
 * con su permiso (`advancedTaxProfile` del módulo que maneja al tercero).
 */
final class AdvancedTaxProfileController extends Controller
{
    public function update(
        int $thirdPartyId,
        SaveAdvancedTaxProfileRequest $request,
        SaveThirdPartyTaxProfileContract $save,
        GetThirdPartyTaxProfileContract $get,
    ): JsonResponse {
        $int = static fn (mixed $value): ?int => $value === null || $value === '' || (int) $value <= 0 ? null : (int) $value;
        $profile = (array) $request->input('taxProfile', []);
        $profile['includesAdvanced'] = true;

        try {
            $save->save(
                $thirdPartyId,
                ThirdPartyTaxProfileInputDTO::fromForm($profile, $int($request->input('taxpayerTypeId')), $request->input('vatResponsibility'), $int($request->input('legislationTypeId'))),
                (string) $request->user()->uuid,
                canEditAdvanced: true,
            );
        } catch (InvalidTaxProfileException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage(), 'error_code' => 'TAX_PROFILE_INVALID'], 422);
        }

        return response()->json(['success' => true, 'data' => $get->execute($thirdPartyId)->toArray()]);
    }
}
