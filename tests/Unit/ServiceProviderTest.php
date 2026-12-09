<?php

declare(strict_types=1);

use Sodeker\ThirdParties\Catalog\CatalogServiceProvider;
use Sodeker\ThirdParties\Employees\EmployeesServiceProvider;
use Sodeker\ThirdParties\ThirdParties\Application\Services\CreateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\UpdateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesUpdateFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Contracts\CreateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\UpdateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesUpdateFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\ThirdPartiesServiceProvider;

it('registra los módulos del paquete', function (): void {
    $providers = array_keys(app()->getLoadedProviders());

    expect($providers)
        ->toContain(CatalogServiceProvider::class)
        ->toContain(ThirdPartiesServiceProvider::class)
        ->toContain(EmployeesServiceProvider::class);
});

it('une la configuración por defecto sin cargar rutas', function (): void {
    expect(config('doma-third-parties.connections.tenant'))->toBe('tenant')
        ->and(config('doma-third-parties.connections.landlord'))->toBe('landlord')
        ->and(config('doma-third-parties.routes.web.enabled'))->toBeFalse()
        ->and(config('doma-third-parties.routes.api.enabled'))->toBeFalse();
});

it('enlaza los contratos para crear y actualizar terceros en local, sin el API', function (): void {
    expect(app(CreateThirdPartiesFromCatalogContract::class))->toBeInstanceOf(CreateThirdPartiesFromCatalogService::class)
        ->and(app(ValidateThirdPartiesFromCatalogContract::class))->toBeInstanceOf(ValidateThirdPartiesFromCatalogService::class)
        ->and(app(UpdateThirdPartiesFromCatalogContract::class))->toBeInstanceOf(UpdateThirdPartiesFromCatalogService::class)
        ->and(app(ValidateThirdPartiesUpdateFromCatalogContract::class))->toBeInstanceOf(ValidateThirdPartiesUpdateFromCatalogService::class);
});
