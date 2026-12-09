<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\Api\V1\LegislationTypeApiController;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\Api\V1\ThirdPartyApiController;

/*
 * API de terceros (`/api/v1/third-parties`). La carga la app que la expone
 * (Suite) con `doma-third-parties.routes.api.enabled`; la pila base (api,
 * auth.api, tenant.api) sale de la configuración.
 */
Route::prefix('third-parties')->group(function (): void {
    Route::get('/', [ThirdPartyApiController::class, 'index']);
    Route::get('/list', [ThirdPartyApiController::class, 'list']);
    // Obsoleto: contrato anterior de un solo tercero, vigente mientras sus consumidores migran a /store.
    Route::post('/create', [ThirdPartyApiController::class, 'storeFromCatalogLegacy']);
    Route::post('/store', [ThirdPartyApiController::class, 'storeFromCatalog']);
    Route::post('/store/validate', [ThirdPartyApiController::class, 'validateFromCatalog']);
    Route::post('/update', [ThirdPartyApiController::class, 'updateFromCatalog']);
    Route::post('/update/validate', [ThirdPartyApiController::class, 'validateUpdateFromCatalog']);
    Route::post('/', [ThirdPartyApiController::class, 'store']);
    Route::put('/{uuid}', [ThirdPartyApiController::class, 'update']);
    Route::delete('/{uuid}', [ThirdPartyApiController::class, 'destroy']);
    Route::get('/find-by-identification/{identification}', [ThirdPartyApiController::class, 'findByIdentification']);
});

// Los catálogos se cachean donde la app tenga el middleware `api.cache`.
$cache = array_key_exists('api.cache', app('router')->getMiddleware()) ? ['api.cache'] : [];

Route::middleware($cache)->prefix('legislation-types')->group(function (): void {
    Route::get('/', [LegislationTypeApiController::class, 'index']);
});
