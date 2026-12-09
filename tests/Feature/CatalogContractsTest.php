<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListContractedAppsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesForModuleContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesWithFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;

/*
| Qué formularios y campos usa una empresa y qué exige un tercero según sus
| tipos. Los formularios son los del paquete (resources/forms); el landlord solo
| dice qué apps tiene contratadas la empresa. Landlord y tenant son dos SQLite
| en memoria con las tablas mínimas.
*/

beforeEach(function (): void {
    $landlord = Schema::connection('landlord');
    $landlord->create('apps', fn (Blueprint $t) => [$t->id(), $t->string('slug')]);
    $landlord->create('tenants', fn (Blueprint $t) => [$t->id(), $t->string('db_database')]);
    $landlord->create('tenant_apps', fn (Blueprint $t) => [$t->id(), $t->integer('tenant_id'), $t->integer('app_id'), $t->char('status', 1)]);

    $tenant = Schema::connection('tenant');
    $tenant->create('shd_third_party_types', fn (Blueprint $t) => [$t->id(), $t->string('code'), $t->string('description'), $t->char('status', 1), $t->softDeletes()]);
    $tenant->create('shd_third_party_type_forms', fn (Blueprint $t) => [$t->id(), $t->integer('third_party_type_id'), $t->string('form_code'), $t->char('status', 1)]);
    $tenant->create('shd_third_party_type_form_fields', fn (Blueprint $t) => [$t->id(), $t->integer('third_party_type_form_id'), $t->string('field_code'), $t->char('required', 1)]);
    $tenant->create('shd_third_party_type_modules', fn (Blueprint $t) => [$t->id(), $t->integer('third_party_type_id'), $t->string('module_code'), $t->softDeletes()]);

    $l = DB::connection('landlord');
    $l->table('apps')->insert([['id' => 1, 'slug' => 'suite'], ['id' => 3, 'slug' => 'sat'], ['id' => 4, 'slug' => 'iris']]);
    $l->table('tenants')->insert(['id' => 7, 'db_database' => DB::connection('tenant')->getDatabaseName()]);
    $l->table('tenant_apps')->insert(['tenant_id' => 7, 'app_id' => 4, 'status' => '1']);

    $t = DB::connection('tenant');
    $t->table('shd_third_party_types')->insert([
        ['id' => 1, 'code' => 'EMPLEADO', 'description' => 'Empleado', 'status' => '1'],
        ['id' => 2, 'code' => 'PROVEEDOR', 'description' => 'Proveedor', 'status' => '1'],
        ['id' => 3, 'code' => '00', 'description' => 'Sin asignar', 'status' => '1'],
        ['id' => 4, 'code' => 'CONTRATISTA', 'description' => 'Contratista', 'status' => '0'],
    ]);
    $t->table('shd_third_party_type_forms')->insert([
        ['id' => 1, 'third_party_type_id' => 1, 'form_code' => 'basic', 'status' => '1'],
        ['id' => 2, 'third_party_type_id' => 1, 'form_code' => 'employees', 'status' => '1'],
        ['id' => 3, 'third_party_type_id' => 2, 'form_code' => 'basic', 'status' => '1'],
        ['id' => 4, 'third_party_type_id' => 2, 'form_code' => 'taxProfile', 'status' => '1'],
        // Formulario que el tipo dejó de pedir: queda inactivo y no cuenta.
        ['id' => 5, 'third_party_type_id' => 2, 'form_code' => 'employees', 'status' => '0'],
    ]);
    $t->table('shd_third_party_type_form_fields')->insert([
        ['third_party_type_form_id' => 1, 'field_code' => 'address', 'required' => '1'],
        ['third_party_type_form_id' => 2, 'field_code' => 'birthDate', 'required' => '1'],
        // El centro de costo depende de SAT: sin SAT, no se exige aunque el tipo lo pida.
        ['third_party_type_form_id' => 2, 'field_code' => 'costCenterCode', 'required' => '1'],
        ['third_party_type_form_id' => 4, 'field_code' => 'vatResponsibility', 'required' => '1'],
        ['third_party_type_form_id' => 5, 'field_code' => 'genderId', 'required' => '1'],
    ]);
    $t->table('shd_third_party_type_modules')->insert([
        ['third_party_type_id' => 1, 'module_code' => 'employees', 'deleted_at' => null],
        // Inactivo: no cuenta para el módulo.
        ['third_party_type_id' => 4, 'module_code' => 'employees', 'deleted_at' => null],
        // Retirado del módulo (borrado lógico): no cuenta.
        ['third_party_type_id' => 2, 'module_code' => 'employees', 'deleted_at' => '2026-12-01 00:00:00'],
    ]);
});

/**
 * Contrata SAT para la empresa de la prueba (con su tabla de centros de costos y,
 * si se pide, un centro activo) y descarta lo leído en esta petición.
 */
function contratarSat(bool $conCentrosActivos = true): void
{
    DB::connection('landlord')->table('tenant_apps')->insert(['tenant_id' => 7, 'app_id' => 3, 'status' => '1']);
    Schema::connection('tenant')->create('sat_cost_centers', fn (Blueprint $t) => [$t->id(), $t->string('full_code'), $t->string('name'), $t->integer('full_code_order')->default(0), $t->char('status', 1), $t->softDeletes()]);
    DB::connection('tenant')->table('sat_cost_centers')->insert(['full_code' => '01', 'name' => 'Administración', 'status' => $conCentrosActivos ? '1' : '0']);
    app()->forgetScopedInstances();
}

/** @return list<string> */
function camposDe(string $formCode): array
{
    $form = collect(app(ListApplicableThirdPartyFormsContract::class)->execute())->firstWhere('code', $formCode);

    return array_column($form->fields, 'code');
}

it('las apps contratadas incluyen siempre la Suite', function (): void {
    expect(app(ListContractedAppsContract::class)->execute())->toEqualCanonicalizing(['suite', 'iris']);

    contratarSat();

    expect(app(ListContractedAppsContract::class)->execute())->toEqualCanonicalizing(['suite', 'iris', 'sat']);
});

it('los formularios del catálogo sirven a la empresa en orden', function (): void {
    $codes = array_map(fn ($form) => $form->code, app(ListApplicableThirdPartyFormsContract::class)->execute());

    expect($codes)->toBe(['basic', 'taxProfile', 'employees']);
});

it('Colaborador solo aplica con Iris contratado: guarda en tablas de Iris', function (): void {
    DB::connection('landlord')->table('tenant_apps')->where('app_id', 4)->delete();
    app()->forgetScopedInstances();

    $codes = array_map(fn ($form) => $form->code, app(ListApplicableThirdPartyFormsContract::class)->execute());
    $empleado = collect(app(ListThirdPartyTypesWithFormsContract::class)->execute())->firstWhere('code', 'EMPLEADO');

    expect($codes)->toBe(['basic', 'taxProfile'])
        ->and($empleado->forms)->toBe(['basic'])
        ->and($empleado->requiredFields)->toBe(['address']);
});

it('el centro de costos solo aparece con SAT contratado y centros activos', function (): void {
    expect(camposDe('employees'))->not->toContain('costCenterCode')
        ->and(camposDe('employees'))->toContain('birthDate');

    contratarSat(conCentrosActivos: false);
    expect(camposDe('employees'))->not->toContain('costCenterCode');

    DB::connection('tenant')->table('sat_cost_centers')->update(['status' => '1']);
    app()->forgetScopedInstances();
    expect(camposDe('employees'))->toContain('costCenterCode');
});

it('los tipos traen sus formularios activos, lo que exigen y los módulos que los usan', function (): void {
    $types = collect(app(ListThirdPartyTypesWithFormsContract::class)->execute())->keyBy('code');

    expect($types->keys()->all())->toEqualCanonicalizing(['EMPLEADO', 'PROVEEDOR'])
        ->and($types['EMPLEADO']->forms)->toBe(['basic', 'employees'])
        ->and($types['EMPLEADO']->requiredFields)->toBe(['address', 'birthDate'])
        ->and($types['EMPLEADO']->modules)->toBe(['employees'])
        ->and($types['PROVEEDOR']->forms)->toBe(['basic', 'taxProfile'])
        ->and($types['PROVEEDOR']->requiredFields)->toBe(['vatResponsibility'])
        ->and($types['PROVEEDOR']->modules)->toBe([]);
});

it('los obligatorios de un tercero son la unión de los que exigen sus tipos', function (): void {
    $resolved = app(ResolveThirdPartyFormsContract::class)->forTypes([1, 2]);

    expect(array_map(fn ($form) => $form->code, $resolved->forms))->toBe(['basic', 'taxProfile', 'employees'])
        ->and($resolved->requiredFields)->toBe(['address', 'birthDate', 'vatResponsibility']);
});

it('con SAT y centros activos se exige también el centro de costo; sin centros, no', function (): void {
    contratarSat(conCentrosActivos: false);
    expect(app(ResolveThirdPartyFormsContract::class)->forTypes([1])->requiredFields)
        ->toBe(['address', 'birthDate']);

    DB::connection('tenant')->table('sat_cost_centers')->update(['status' => '1']);
    app()->forgetScopedInstances();
    expect(app(ResolveThirdPartyFormsContract::class)->forTypes([1])->requiredFields)
        ->toBe(['address', 'birthDate', 'costCenterCode']);
});

it('un tercero sin tipos es un tercero base: solo el formulario core y nada obligatorio', function (): void {
    $resolved = app(ResolveThirdPartyFormsContract::class)->forTypes([]);

    expect(array_map(fn ($form) => $form->code, $resolved->forms))->toBe(['basic'])
        ->and($resolved->requiredFields)->toBe([]);
});

it('el módulo toma sus tipos activos de Tipos Tercero, no de un código fijo', function (): void {
    expect(app(ListThirdPartyTypesForModuleContract::class)->execute('employees'))->toBe([1])
        ->and(app(ListThirdPartyTypesForModuleContract::class)->execute('otroModulo'))->toBe([]);
});
