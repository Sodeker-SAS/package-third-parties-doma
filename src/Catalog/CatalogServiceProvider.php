<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog;

use Illuminate\Support\ServiceProvider;
use Sodeker\ThirdParties\Catalog\Application\Services\ListApplicableThirdPartyFormsService;
use Sodeker\ThirdParties\Catalog\Application\Services\ListContractedAppsService;
use Sodeker\ThirdParties\Catalog\Application\Services\ListThirdPartyTypesForModuleService;
use Sodeker\ThirdParties\Catalog\Application\Services\ListThirdPartyTypesWithFormsService;
use Sodeker\ThirdParties\Catalog\Application\Services\ResolveBaseThirdPartyTypeExtensionsService;
use Sodeker\ThirdParties\Catalog\Application\Services\ResolveThirdPartyFormsService;
use Sodeker\ThirdParties\Catalog\Application\Support\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListContractedAppsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesForModuleContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesWithFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveBaseThirdPartyTypeExtensionsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ThirdPartyFieldDataContract;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\CurrentTenantRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyFormCatalogRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyTypeFormRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\Services\ApplicableThirdPartyFormsResolver;
use Sodeker\ThirdParties\Catalog\Infrastructure\Config\FileThirdPartyFormCatalogRepository;
use Sodeker\ThirdParties\Catalog\Infrastructure\Database\Repositories\LandlordCurrentTenantRepository;
use Sodeker\ThirdParties\Catalog\Infrastructure\Database\Repositories\QueryThirdPartyTypeFormRepository;

/**
 * Módulo Catalog: junta el catálogo de formularios de terceros (código del
 * paquete) con los tipos tercero de la empresa (base tenant) para decir qué
 * formularios aplican a un tercero, qué campos son obligatorios y qué tipos usa
 * cada módulo extensión.
 */
final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // singleton: el catálogo es código (del paquete y de la app), igual para toda empresa.
        $this->app->singleton(ThirdPartyFormCatalogRepositoryInterface::class, static fn ($app): FileThirdPartyFormCatalogRepository => new FileThirdPartyFormCatalogRepository([
            ...array_values((array) $app['config']->get('doma-third-parties.forms', [])),
            ...array_values((array) $app['config']->get('doma-third-parties.app_forms', [])),
        ]));
        $this->app->bind(ThirdPartyTypeFormRepositoryInterface::class, static fn ($app): QueryThirdPartyTypeFormRepository => new QueryThirdPartyTypeFormRepository(
            (string) $app['config']->get('doma-third-parties.connections.tenant'),
        ));
        $this->app->bind(CurrentTenantRepositoryInterface::class, static fn ($app): LandlordCurrentTenantRepository => new LandlordCurrentTenantRepository(
            (string) $app['config']->get('doma-third-parties.connections.tenant'),
            (string) $app['config']->get('doma-third-parties.connections.landlord'),
        ));

        // scoped: el catálogo de la empresa se lee una vez por petición y no pasa a la siguiente.
        $this->app->scoped(ThirdPartyCatalogSnapshot::class, static fn ($app): ThirdPartyCatalogSnapshot => new ThirdPartyCatalogSnapshot(
            $app->make(ThirdPartyFormCatalogRepositoryInterface::class),
            $app->make(ThirdPartyTypeFormRepositoryInterface::class),
            $app->make(CurrentTenantRepositoryInterface::class),
            $app->make(ApplicableThirdPartyFormsResolver::class),
            $app->tagged(ThirdPartyFieldDataContract::class),
        ));

        $this->app->bind(ListApplicableThirdPartyFormsContract::class, ListApplicableThirdPartyFormsService::class);
        $this->app->bind(ListThirdPartyTypesWithFormsContract::class, ListThirdPartyTypesWithFormsService::class);
        $this->app->bind(ResolveThirdPartyFormsContract::class, ResolveThirdPartyFormsService::class);
        $this->app->bind(ListThirdPartyTypesForModuleContract::class, ListThirdPartyTypesForModuleService::class);
        $this->app->bind(ListContractedAppsContract::class, ListContractedAppsService::class);
        $this->app->bind(ResolveBaseThirdPartyTypeExtensionsContract::class, ResolveBaseThirdPartyTypeExtensionsService::class);
    }
}
