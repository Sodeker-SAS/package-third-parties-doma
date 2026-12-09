<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\EmailRepositoryInterface;

/** Autocompletar de correos del tercero (`?q=&limit=`). Cada app monta la ruta con su pila. */
final class EmailSearchController extends Controller
{
    public function search(Request $request, EmailRepositoryInterface $emails): JsonResponse
    {
        return response()->json(['data' => $emails->search(mb_substr((string) $request->query('q', ''), 0, 120), (int) $request->query('limit', 10))]);
    }
}
