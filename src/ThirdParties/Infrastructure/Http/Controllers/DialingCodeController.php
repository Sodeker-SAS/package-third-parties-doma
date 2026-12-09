<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Indicativos telefónicos de la empresa (`shd_dialing_codes`) para el campo de
 * teléfono del tercero. Responde con la forma que espera el campo
 * (`data.data`, igual que la ruta de Suite).
 */
final class DialingCodeController extends Controller
{
    public function index(): JsonResponse
    {
        $codes = DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'))
            ->table('shd_dialing_codes')
            ->orderBy('description')
            ->get(['id', 'description', 'flag_url', 'code'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'description' => (string) $row->description,
                'flagUrl' => $row->flag_url,
                'code' => (string) $row->code,
            ])
            ->all();

        return response()->json(['data' => ['data' => $codes]]);
    }
}
