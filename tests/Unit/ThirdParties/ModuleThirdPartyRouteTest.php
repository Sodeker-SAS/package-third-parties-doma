<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionViewContract;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\ModuleThirdPartyController;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Support\ModuleThirdPartyRoute;

/** Petición a una ruta con los `defaults` que fija la app. */
function moduleRequest(array $defaults): Request
{
    $route = new Route('GET', 'aliados/create', []);
    foreach ($defaults as $key => $value) {
        $route->defaults($key, $value);
    }
    $request = Request::create('/aliados/create');
    $route->bind($request);
    $request->setRouteResolver(static fn (): Route => $route);

    return $request;
}

it('lee de la ruta el módulo, el formulario, el permiso y las vistas', function (): void {
    $route = ModuleThirdPartyRoute::fromRequest(moduleRequest([
        'third_party_module' => 'partnersModule',
        'third_party_form' => 'partners',
        'third_party_permission' => 'partnersPermission',
        'third_party_views' => ['create' => 'Partners/Create', 'edit' => 'Partners/Edit', 'show' => 'Partners/Show'],
    ]));

    expect($route->module)->toBe('partnersModule')
        ->and($route->form)->toBe('partners')
        ->and($route->permission)->toBe('partnersPermission')
        ->and($route->view('edit'))->toBe('Partners/Edit');
});

it('el formulario y el permiso son los del módulo si la ruta no los fija', function (): void {
    $route = ModuleThirdPartyRoute::fromRequest(moduleRequest(['third_party_module' => 'partners']));

    expect($route->form)->toBe('partners')
        ->and($route->permission)->toBe('partners');
});

it('falla si la ruta no declara el módulo o la vista', function (): void {
    expect(fn () => ModuleThirdPartyRoute::fromRequest(moduleRequest([])))
        ->toThrow(LogicException::class, 'third_party_module');

    expect(fn () => ModuleThirdPartyRoute::fromRequest(moduleRequest(['third_party_module' => 'partners']))->view('show'))
        ->toThrow(LogicException::class, 'show');
});

it('el controlador de módulo recibe las extensiones que etiqueta la app', function (): void {
    $view = new class implements ThirdPartyExtensionViewContract
    {
        public function formCode(): string
        {
            return 'partners';
        }

        public function options(): array
        {
            return [];
        }

        public function state(int $thirdPartyId, bool $forForm): ?array
        {
            return null;
        }
    };
    app()->instance('test.partners.view', $view);
    app()->tag('test.partners.view', ThirdPartyExtensionViewContract::class);

    $controller = app(ModuleThirdPartyController::class);
    $views = (new ReflectionProperty($controller, 'extensionViews'))->getValue($controller);

    expect($views)->toHaveKeys(['employees', 'partners'])
        ->and($views['partners'])->toBe($view);
});
