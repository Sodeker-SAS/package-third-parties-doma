<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Sodeker\Attachments\Contracts\AttachmentStoragePort;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\Support\Search\SearchRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartiesFromCatalogHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\DeleteThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\SaveThirdPartyAttachmentHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\UpdateThirdPartiesFromCatalogHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\AccountsListThirdPartyVoucherDetailsService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ApplyThirdPartyUpdateService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\AutocompleteThirdPartiesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\CreateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\DeleteThirdPartyAttachmentService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FilterThirdPartiesByTypeService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\GetThirdPartyEmailsService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ListThirdPartiesLookupService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ListThirdPartyAttachmentsService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ListThirdPartyEmailsLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ListThirdPartyFormCatalogsService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\MatchThirdPartyEmailsLinksRowService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyAttachmentUrlService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyAttachmentService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyExtensionsService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SearchThirdPartyOptionsService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\StoreThirdPartyFromPreparedService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SuggestThirdPartiesByIdentificationService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyAttachmentsReferenceService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyDisplayService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyEditPolicyService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyIdResolverService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\UnifyThirdPartyProcessService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\UpdateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesUpdateFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyDocumentClassificationService;
use Sodeker\ThirdParties\ThirdParties\Contracts\CreateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\DeleteThirdPartyAttachmentContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\FilterThirdPartiesByTypeContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\GetThirdPartyEmailsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartiesContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyAttachmentsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyEmailsLinksContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyFormCatalogsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\MatchThirdPartyEmailsLinksRowContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyAttachmentContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyExtensionsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\SearchThirdPartyOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyAccountReceivablesContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyAccountsListVoucherDetailsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyDisplayContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyEditBlockerContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionRemovalContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionSaverContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionViewContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyIdResolverContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyReferenceContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyVoucherDetailsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\UpdateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesUpdateFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Gateways\ModulePermissionGatewayInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\AppBaseUrlRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\EmailRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartiesListRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyCatalogSnapshotRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyEmailsLinksListRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyEmailsRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyOptionRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyUsageRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentLegislationTypeRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartiesListRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyAttachmentRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyCatalogSnapshotRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyEmailsLinksListRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyEmailsRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyTypesLinksRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\LandlordAppBaseUrlRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\QueryEmailRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\QuerySharedCatalogRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\QueryThirdPartyAddressRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\QueryThirdPartyOptionRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\QueryThirdPartyUsageRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Gateways\DenyAllModulePermissionGateway;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\ModuleThirdPartyController;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\ThirdPartyWebController;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Exceptions\RenderInactiveThirdPartyType;

/**
 * Módulo ThirdParties: el tercero base. Datos de identificación, contacto,
 * dirección, correos, adjuntos y perfil tributario, con sus vínculos a los
 * tipos tercero de la empresa. Lo usan Suite y las apps hijas en local; la API
 * `/api/v1/third-parties` la carga la app que la expone (Suite).
 *
 * Los puntos de extensión (ThirdPartyReferenceContract, ThirdPartyEditBlockerContract…)
 * los implementan los módulos de cada app con `$this->app->tag(...)`.
 */
final class ThirdPartiesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $tenant = static fn ($app): string => (string) $app['config']->get('doma-third-parties.connections.tenant');

        // Puertos sobre las tablas compartidas de la empresa.
        $this->app->bind(SharedCatalogRepositoryInterface::class, static fn ($app): QuerySharedCatalogRepository => new QuerySharedCatalogRepository($tenant($app)));
        $this->app->bind(EmailRepositoryInterface::class, static fn ($app): QueryEmailRepository => new QueryEmailRepository($tenant($app)));
        $this->app->bind(ThirdPartyAddressRepositoryInterface::class, static fn ($app): QueryThirdPartyAddressRepository => new QueryThirdPartyAddressRepository($tenant($app)));
        $this->app->bind(ThirdPartyOptionRepositoryInterface::class, static fn ($app): QueryThirdPartyOptionRepository => new QueryThirdPartyOptionRepository($tenant($app)));
        // scoped: las referencias al tercero se leen una vez por base y por petición.
        $this->app->scoped(ThirdPartyUsageRepositoryInterface::class, static fn ($app): QueryThirdPartyUsageRepository => new QueryThirdPartyUsageRepository(
            $tenant($app),
            array_values((array) $app['config']->get('doma-third-parties.usage.ignored_table_prefixes', [])),
            (array) $app['config']->get('doma-third-parties.usage.extra_references', []),
            array_values((array) $app['config']->get('doma-third-parties.usage.extension_tables', [])),
        ));

        // Repositorios propios.
        $this->app->bind(ThirdPartyRepositoryInterface::class, EloquentThirdPartyRepository::class);
        $this->app->bind(LegislationTypeRepositoryInterface::class, EloquentLegislationTypeRepository::class);
        $this->app->bind(ThirdPartyTypesLinksRepositoryInterface::class, EloquentThirdPartyTypesLinksRepository::class);
        $this->app->bind(ThirdPartyEmailsRepositoryInterface::class, EloquentThirdPartyEmailsRepository::class);
        $this->app->bind(ThirdPartyAttachmentRepositoryInterface::class, EloquentThirdPartyAttachmentRepository::class);
        $this->app->scoped(ThirdPartiesListRepositoryInterface::class, EloquentThirdPartiesListRepository::class);
        $this->app->scoped(ThirdPartyEmailsLinksListRepositoryInterface::class, EloquentThirdPartyEmailsLinksListRepository::class);

        // Contratos públicos del módulo.
        $this->app->scoped(ListThirdPartiesContract::class, ListThirdPartiesLookupService::class);
        $this->app->scoped(ListThirdPartyEmailsLinksContract::class, ListThirdPartyEmailsLinksService::class);
        $this->app->scoped(MatchThirdPartyEmailsLinksRowContract::class, MatchThirdPartyEmailsLinksRowService::class);
        $this->app->scoped(GetThirdPartyEmailsContract::class, GetThirdPartyEmailsService::class);
        $this->app->bind(ThirdPartyDisplayContract::class, ThirdPartyDisplayService::class);
        $this->app->bind(ThirdPartyIdResolverContract::class, ThirdPartyIdResolverService::class);
        $this->app->bind(SearchThirdPartyOptionsContract::class, SearchThirdPartyOptionsService::class);
        $this->app->bind(FilterThirdPartiesByTypeContract::class, FilterThirdPartiesByTypeService::class);
        $this->app->bind(ListThirdPartyFormCatalogsContract::class, ListThirdPartyFormCatalogsService::class);

        $this->app->when(ThirdPartyWebController::class)->needs('$extensionViews')->giveTagged(ThirdPartyExtensionViewContract::class);
        $this->app->when(ModuleThirdPartyController::class)->needs('$extensionViews')->giveTagged(ThirdPartyExtensionViewContract::class);
        $this->app->when(AutocompleteThirdPartiesService::class)->needs(SearchRepositoryInterface::class)->give(EloquentThirdPartyRepository::class);
        $this->app->when(SuggestThirdPartiesByIdentificationService::class)->needs(SearchRepositoryInterface::class)->give(EloquentThirdPartyRepository::class);

        // Permisos del usuario en un módulo: cada app registra su adaptador; sin él, se niega todo.
        $this->app->bindIf(ModulePermissionGatewayInterface::class, DenyAllModulePermissionGateway::class);

        // Puntos de extensión: los adjuntos del propio tercero cuentan como referencia.
        $this->app->tag(ThirdPartyAttachmentsReferenceService::class, ThirdPartyReferenceContract::class);
        $this->app->bind(UnifyThirdPartyProcessService::class, static fn ($app): UnifyThirdPartyProcessService => new UnifyThirdPartyProcessService(
            $app->make(ThirdPartyRepositoryInterface::class),
            $app->tagged(ThirdPartyReferenceContract::class),
            $app->tagged(ThirdPartyVoucherDetailsContract::class),
            $app->tagged(ThirdPartyAccountReceivablesContract::class),
        ));
        $this->app->bind(ThirdPartyEditPolicyService::class, static fn ($app): ThirdPartyEditPolicyService => new ThirdPartyEditPolicyService(
            $app->tagged(ThirdPartyEditBlockerContract::class),
        ));
        $this->app->bind(AccountsListThirdPartyVoucherDetailsService::class, static fn ($app): AccountsListThirdPartyVoucherDetailsService => new AccountsListThirdPartyVoucherDetailsService(
            $app->tagged(ThirdPartyAccountsListVoucherDetailsContract::class),
        ));

        // Eliminar: el tercero, sus registros propios y sus extensiones, si nadie los usa.
        $this->app->bind(DeleteThirdPartyHandler::class, static fn ($app): DeleteThirdPartyHandler => new DeleteThirdPartyHandler(
            $app->make(ThirdPartyRepositoryInterface::class),
            $app->make(ThirdPartyUsageRepositoryInterface::class),
            $app->make(ThirdPartyAddressRepositoryInterface::class),
            $app->tagged(ThirdPartyExtensionRemovalContract::class),
            $tenant($app),
        ));

        // Extensiones del tercero (Empleado…): despacho por código de formulario.
        $this->app->bind(SaveThirdPartyExtensionsContract::class, static fn ($app): SaveThirdPartyExtensionsService => new SaveThirdPartyExtensionsService(
            $app->make(ResolveThirdPartyFormsContract::class),
            $app->tagged(ThirdPartyExtensionSaverContract::class),
        ));

        // Servicios con dependencias explícitas.
        // Adjuntos: el archivo lo guarda `sodeker/laravel-attachments` por app y
        // empresa; la fila, el paquete en `shd_third_party_attachments`.
        $this->app->scoped(AppBaseUrlRepositoryInterface::class, static fn ($app): LandlordAppBaseUrlRepository => new LandlordAppBaseUrlRepository(
            (string) $app['config']->get('doma-third-parties.connections.landlord', 'landlord'),
        ));
        $this->app->bind(ResolveThirdPartyAttachmentUrlService::class, static fn ($app): ResolveThirdPartyAttachmentUrlService => new ResolveThirdPartyAttachmentUrlService(
            $app->make(AttachmentStoragePort::class),
            $app->make(AppBaseUrlRepositoryInterface::class),
            (string) $app['config']->get('doma-third-parties.app', 'suite'),
        ));
        $this->app->bind(SaveThirdPartyAttachmentHandler::class, static fn ($app): SaveThirdPartyAttachmentHandler => new SaveThirdPartyAttachmentHandler(
            $app->make(ThirdPartyAttachmentRepositoryInterface::class),
            $app->make(AttachmentStoragePort::class),
            $app->make(ValidateThirdPartyDocumentClassificationService::class),
            $app->make(ResolveThirdPartyAttachmentUrlService::class),
            (string) $app['config']->get('doma-third-parties.app', 'suite'),
            (string) $app['config']->get('doma-third-parties.connections.tenant', 'tenant'),
        ));
        $this->app->bind(SaveThirdPartyAttachmentContract::class, SaveThirdPartyAttachmentService::class);
        $this->app->bind(ListThirdPartyAttachmentsContract::class, ListThirdPartyAttachmentsService::class);
        $this->app->bind(DeleteThirdPartyAttachmentContract::class, DeleteThirdPartyAttachmentService::class);
        $this->app->bind(ResolveThirdPartyWebFormRulesService::class, static fn ($app): ResolveThirdPartyWebFormRulesService => new ResolveThirdPartyWebFormRulesService(
            $app->make(ResolveThirdPartyFormsContract::class),
            $app->make(SharedCatalogRepositoryInterface::class),
        ));

        // Terceros por lotes desde códigos de catálogo: el API (store, update y sus
        // validate) y las apps que los crean en local usan los mismos contratos.
        $this->app->bind(ThirdPartyCatalogSnapshotRepositoryInterface::class, EloquentThirdPartyCatalogSnapshotRepository::class);
        $this->app->bind(CreateThirdPartiesFromCatalogHandler::class, static fn ($app): CreateThirdPartiesFromCatalogHandler => new CreateThirdPartiesFromCatalogHandler(
            $app->make(ValidateThirdPartiesFromCatalogService::class),
            $app->make(StoreThirdPartyFromPreparedService::class),
            $app->make(ThirdPartyRepositoryInterface::class),
            $app['db'],
            max(1, (int) $app['config']->get('doma-third-parties.batch.chunk', 100)),
            $tenant($app),
        ));
        $this->app->bind(UpdateThirdPartiesFromCatalogHandler::class, static fn ($app): UpdateThirdPartiesFromCatalogHandler => new UpdateThirdPartiesFromCatalogHandler(
            $app->make(ValidateThirdPartiesUpdateFromCatalogService::class),
            $app->make(ApplyThirdPartyUpdateService::class),
            $app['db'],
            $tenant($app),
        ));
        $this->app->bind(CreateThirdPartiesFromCatalogContract::class, CreateThirdPartiesFromCatalogService::class);
        $this->app->bind(ValidateThirdPartiesFromCatalogContract::class, ValidateThirdPartiesFromCatalogService::class);
        $this->app->bind(UpdateThirdPartiesFromCatalogContract::class, UpdateThirdPartiesFromCatalogService::class);
        $this->app->bind(ValidateThirdPartiesUpdateFromCatalogContract::class, ValidateThirdPartiesUpdateFromCatalogService::class);
    }

    public function boot(): void
    {
        $config = $this->app['config'];

        if ($config->get('doma-third-parties.routes.api.enabled')) {
            Route::middleware((array) $config->get('doma-third-parties.routes.api.middleware'))
                ->prefix((string) $config->get('doma-third-parties.routes.api.prefix', 'api/v1'))
                ->group(__DIR__.'/Infrastructure/Http/Routes/api.php');
        }

        // Un tipo inactivo pedido para un tercero que no lo tenía responde 422 en
        // todas las apps, lo guarde Terceros, Colaborador o un módulo extensión.
        $this->callAfterResolving(ExceptionHandler::class, static function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(new RenderInactiveThirdPartyType);
            }
        });
    }
}
