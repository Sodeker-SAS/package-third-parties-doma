<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles;

use Illuminate\Support\ServiceProvider;
use Sodeker\ThirdParties\TaxProfiles\Application\Handlers\SaveThirdPartyTaxProfileHandler;
use Sodeker\ThirdParties\TaxProfiles\Application\Services\GetThirdPartyTaxProfileService;
use Sodeker\ThirdParties\TaxProfiles\Application\Services\ListTaxProfileOptionsService;
use Sodeker\ThirdParties\TaxProfiles\Application\Services\ResolveThirdPartyTaxProfileAtDateService;
use Sodeker\ThirdParties\TaxProfiles\Application\Services\SaveThirdPartyTaxProfileService;
use Sodeker\ThirdParties\TaxProfiles\Contracts\GetThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Contracts\ListTaxProfileOptionsContract;
use Sodeker\ThirdParties\TaxProfiles\Contracts\ResolveThirdPartyTaxProfileAtDateContract;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxCatalogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxProfileAuditLogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\ThirdPartyTaxProfileRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxProfileVersioning;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxResponsibilityRules;
use Sodeker\ThirdParties\TaxProfiles\Infrastructure\Database\Repositories\QueryTaxCatalogRepository;
use Sodeker\ThirdParties\TaxProfiles\Infrastructure\Database\Repositories\QueryTaxProfileAuditLogRepository;
use Sodeker\ThirdParties\TaxProfiles\Infrastructure\Database\Repositories\QueryThirdPartyTaxProfileRepository;

/**
 * Módulo TaxProfiles: el perfil tributario del tercero (DOMA-183), compartido por
 * todas las apps. Versión nacional con historial por vigencia, responsabilidades
 * del RUT con vigencia, actividades CIIU, condiciones especiales, perfiles
 * municipales de ICA y bitácora. Lo usan el tercero de cualquier app y la empresa.
 */
final class TaxProfilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $tenant = static fn ($app): string => (string) $app['config']->get('doma-third-parties.connections.tenant', 'tenant');

        $this->app->bind(ThirdPartyTaxProfileRepositoryInterface::class, static fn ($app) => new QueryThirdPartyTaxProfileRepository($tenant($app)));
        $this->app->bind(TaxProfileAuditLogRepositoryInterface::class, static fn ($app) => new QueryTaxProfileAuditLogRepository($tenant($app)));
        $this->app->bind(TaxCatalogRepositoryInterface::class, static fn ($app) => new QueryTaxCatalogRepository($tenant($app)));

        $this->app->bind(SaveThirdPartyTaxProfileHandler::class, static fn ($app) => new SaveThirdPartyTaxProfileHandler(
            $app->make(ThirdPartyTaxProfileRepositoryInterface::class),
            $app->make(TaxProfileAuditLogRepositoryInterface::class),
            $app->make(TaxCatalogRepositoryInterface::class),
            new TaxProfileVersioning,
            new TaxResponsibilityRules,
            $tenant($app),
        ));

        $this->app->bind(SaveThirdPartyTaxProfileContract::class, SaveThirdPartyTaxProfileService::class);
        $this->app->bind(GetThirdPartyTaxProfileContract::class, GetThirdPartyTaxProfileService::class);
        $this->app->bind(ResolveThirdPartyTaxProfileAtDateContract::class, ResolveThirdPartyTaxProfileAtDateService::class);
        $this->app->bind(ListTaxProfileOptionsContract::class, ListTaxProfileOptionsService::class);
    }
}
