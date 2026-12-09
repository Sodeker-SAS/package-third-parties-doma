<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties;

use Illuminate\Support\ServiceProvider;
use Sodeker\ThirdParties\Catalog\CatalogServiceProvider;
use Sodeker\ThirdParties\Employees\EmployeesServiceProvider;
use Sodeker\ThirdParties\TaxProfiles\TaxProfilesServiceProvider;
use Sodeker\ThirdParties\ThirdParties\ThirdPartiesServiceProvider;

/**
 * Punto de entrada del paquete. Laravel lo descubre solo (extra.laravel.providers).
 *
 * Une la configuración y registra los módulos:
 *  - Catalog: formularios de terceros y lo que cada tipo exige.
 *  - ThirdParties: el tercero base (datos, correos, dirección, adjuntos y perfil tributario).
 *  - Employees: la extensión de empleado.
 */
final class DomaThirdPartiesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(self::configPath(), 'doma-third-parties');

        $this->app->register(CatalogServiceProvider::class);
        $this->app->register(ThirdPartiesServiceProvider::class);
        $this->app->register(TaxProfilesServiceProvider::class);
        $this->app->register(EmployeesServiceProvider::class);
    }

    public function boot(): void
    {
        $this->publishes([
            self::configPath() => config_path('doma-third-parties.php'),
        ], 'doma-third-parties-config');
    }

    private static function configPath(): string
    {
        return __DIR__.'/../config/doma-third-parties.php';
    }
}
