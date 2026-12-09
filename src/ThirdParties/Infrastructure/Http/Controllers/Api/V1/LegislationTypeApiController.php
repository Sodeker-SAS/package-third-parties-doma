<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Sodeker\ThirdParties\ThirdParties\Application\Services\PaginateLegislationTypesForApiService;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\IndexLegislationTypesApiRequest;

final class LegislationTypeApiController extends Controller
{
    public function __construct(private readonly PaginateLegislationTypesForApiService $service) {}

    public function index(IndexLegislationTypesApiRequest $request): JsonResponse
    {
        $v = $request->validated();
        $p = $this->service->execute($request->except(['page', 'per_page', 'sort']), isset($v['page']) ? (int) $v['page'] : null, isset($v['per_page']) ? (int) $v['per_page'] : null, isset($v['sort']) ? (string) $v['sort'] : null);

        return response()->json(['success' => true, 'data' => $p['data'], 'meta' => $p['meta']]);
    }
}
