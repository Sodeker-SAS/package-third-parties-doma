<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\ServiceProvider;
use Sodeker\ThirdParties\Catalog\Contracts\ThirdPartyFieldDataContract;
use Sodeker\ThirdParties\Employees\Application\Handlers\SaveEmployeeExtensionHandler;
use Sodeker\ThirdParties\Employees\Application\Services\ActiveCostCentersFieldDataService;
use Sodeker\ThirdParties\Employees\Application\Services\EmployeeExtensionRemovalService;
use Sodeker\ThirdParties\Employees\Application\Services\EmployeeExtensionSaverService;
use Sodeker\ThirdParties\Employees\Application\Services\EmployeeExtensionViewService;
use Sodeker\ThirdParties\Employees\Application\Services\GetEmployeeExtensionService;
use Sodeker\ThirdParties\Employees\Application\Services\ListEmployeeOptionsService;
use Sodeker\ThirdParties\Employees\Application\Services\NullSyncEmployeeUserService;
use Sodeker\ThirdParties\Employees\Contracts\GetEmployeeExtensionContract;
use Sodeker\ThirdParties\Employees\Contracts\ListEmployeeOptionsContract;
use Sodeker\ThirdParties\Employees\Contracts\SyncEmployeeUserContract;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeCatalogRepositoryInterface;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\Employees\Infrastructure\Database\Repositories\QueryEmployeeCatalogRepository;
use Sodeker\ThirdParties\Employees\Infrastructure\Database\Repositories\QueryEmployeeExtensionRepository;
use Sodeker\ThirdParties\Employees\Infrastructure\Http\Exceptions\RenderInvalidEmployeeExtension;
use Sodeker\ThirdParties\ThirdParties\Contracts\FilterThirdPartiesByTypeContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionRemovalContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionSaverContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionViewContract;

/**
 * Módulo Employees: la extensión Empleado del tercero (formulario `employees`,
 * primera extensión de DOMA). Guarda `irs_employees` y sus familiares desde
 * cualquier app que tenga el paquete. El usuario DOMA del empleado lo sincroniza
 * la app con `SyncEmployeeUserContract` (por defecto, nada).
 */
final class EmployeesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $tenant = static fn ($app): string => (string) $app['config']->get('doma-third-parties.connections.tenant', 'tenant');

        $this->app->bind(EmployeeExtensionRepositoryInterface::class, static fn ($app) => new QueryEmployeeExtensionRepository(
            $tenant($app),
            array_values((array) $app['config']->get('doma-third-parties.usage.employees.own_tables', [])),
            (array) $app['config']->get('doma-third-parties.usage.employees.extra_references', []),
        ));
        $this->app->bind(EmployeeCatalogRepositoryInterface::class, static fn ($app) => new QueryEmployeeCatalogRepository($tenant($app)));

        // La app reemplaza este binding con su sincronización de usuarios.
        if (! $this->app->bound(SyncEmployeeUserContract::class)) {
            $this->app->bind(SyncEmployeeUserContract::class, NullSyncEmployeeUserService::class);
        }

        $this->app->bind(SaveEmployeeExtensionHandler::class, static fn ($app) => new SaveEmployeeExtensionHandler(
            $app->make(EmployeeExtensionRepositoryInterface::class),
            $app->make(SyncEmployeeUserContract::class),
            $app->make(FilterThirdPartiesByTypeContract::class),
            $tenant($app),
        ));

        $this->app->bind(GetEmployeeExtensionContract::class, GetEmployeeExtensionService::class);
        $this->app->bind(ListEmployeeOptionsContract::class, ListEmployeeOptionsService::class);
        $this->app->tag(EmployeeExtensionSaverService::class, ThirdPartyExtensionSaverContract::class);
        $this->app->tag(EmployeeExtensionViewService::class, ThirdPartyExtensionViewContract::class);
        $this->app->tag(EmployeeExtensionRemovalService::class, ThirdPartyExtensionRemovalContract::class);
        $this->app->tag(ActiveCostCentersFieldDataService::class, ThirdPartyFieldDataContract::class);
    }

    public function boot(): void
    {
        // Una extensión Empleado inválida responde 422 con el error de cada campo en
        // todas las apps, la guarde el formulario Colaborador o el de Terceros.
        $this->callAfterResolving(ExceptionHandler::class, static function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(new RenderInvalidEmployeeExtension);
            }
        });
    }
}
