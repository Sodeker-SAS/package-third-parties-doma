<?php

declare(strict_types=1);

use Sodeker\ThirdParties\Catalog\Contracts\ResolveBaseThirdPartyTypeExtensionsContract;
use Sodeker\ThirdParties\Catalog\Domain\Exceptions\InvalidThirdPartyFormCatalogException;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyFormCatalogRepositoryInterface;

/** Catálogo con los formularios de la app que se le pasen (`doma-third-parties.app_forms`). */
function withAppForms(string ...$files): void
{
    config()->set('doma-third-parties.app_forms', array_map(
        static fn (string $file): string => __DIR__.'/../../Fixtures/forms/'.$file.'.php',
        $files,
    ));
    app()->forgetInstance(ThirdPartyFormCatalogRepositoryInterface::class);
}

it('suma al catálogo los formularios de la app, en su orden', function (): void {
    withAppForms('partnerForm');

    $forms = app(ThirdPartyFormCatalogRepositoryInterface::class)->all();
    $partner = collect($forms)->firstWhere('code', 'partners');

    expect(array_map(fn ($form) => $form->code, $forms))->toBe(['basic', 'taxProfile', 'employees', 'partners'])
        ->and($partner->module)->toBe('partnersModule')
        ->and($partner->baseTypes)->toBe(['INMOB', 'PROPIETARIO'])
        ->and($partner->hasField('partnerLinkage'))->toBeTrue();
});

it('sin formularios de la app el catálogo es el del paquete', function (): void {
    expect(array_map(fn ($form) => $form->code, app(ThirdPartyFormCatalogRepositoryInterface::class)->all()))
        ->toBe(['basic', 'taxProfile', 'employees']);
});

it('liga cada tipo base a su extensión: la del paquete y la que declara un formulario de la app', function (): void {
    withAppForms('partnerForm');
    $extensions = app(ResolveBaseThirdPartyTypeExtensionsContract::class);

    expect($extensions->all())->toBe([
        'EMPLEADO' => ['module' => 'employees', 'form' => 'employees'],
        'INMOB' => ['module' => 'partnersModule', 'form' => 'partners'],
        'PROPIETARIO' => ['module' => 'partnersModule', 'form' => 'partners'],
    ])
        ->and($extensions->forCode(' propietario '))->toBe(['module' => 'partnersModule', 'form' => 'partners'])
        ->and($extensions->forCode('CLIENTE'))->toBeNull();
});

it('rechaza un formulario que liga un tipo que no es base, sin módulo o un tipo ya ligado', function (string $file, string $message): void {
    withAppForms($file);

    expect(fn () => app(ResolveBaseThirdPartyTypeExtensionsContract::class)->all())
        ->toThrow(InvalidThirdPartyFormCatalogException::class, $message);
})->with([
    'tipo que no es base' => ['notBaseTypeForm', 'no es un tipo base'],
    'sin módulo' => ['withoutModuleForm', 'sin el módulo'],
    'tipo ya ligado' => ['takenTypeForm', 'ya nace ligado'],
]);
