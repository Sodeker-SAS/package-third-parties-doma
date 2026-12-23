<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Sodeker\ThirdParties\ThirdParties\Contracts\FilterThirdPartiesByTypeContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\SearchThirdPartyOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\ThirdParty;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyRepository;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\ThirdPartySearchController;

/*
| Terceros por tipo, por código: el listado, el buscador del autocompletar, la ruta
| que limita tipos y la validación de lo elegido. Siempre fallan cerrado: una lista
| de tipos vacía o códigos que la empresa no tiene no devuelven terceros.
*/

beforeEach(function (): void {
    $schema = Schema::connection('tenant');
    $schema->create('shd_third_parties', fn (Blueprint $t) => [
        $t->id(), $t->string('full_name'), $t->string('identification_number')->nullable(), $t->char('status', 1), $t->softDeletes(),
    ]);
    $schema->create('shd_third_party_types', fn (Blueprint $t) => [$t->id(), $t->string('code'), $t->string('description'), $t->char('status', 1)->default('1'), $t->softDeletes()]);
    $schema->create('shd_third_party_type_links', fn (Blueprint $t) => [$t->id(), $t->integer('third_party_id'), $t->integer('third_party_type_id'), $t->softDeletes()]);

    $db = DB::connection('tenant');
    $db->table('shd_third_party_types')->insert([
        ['id' => 1, 'code' => 'CLIENTE', 'description' => 'Cliente', 'deleted_at' => null],
        ['id' => 2, 'code' => 'PROVEEDOR', 'description' => 'Proveedor', 'deleted_at' => null],
        ['id' => 3, 'code' => 'eps', 'description' => 'EPS', 'deleted_at' => null],
        // Tipo borrado: sus vínculos no cuentan.
        ['id' => 4, 'code' => 'ARL', 'description' => 'ARL', 'deleted_at' => '2026-12-01 00:00:00'],
    ]);
    $db->table('shd_third_parties')->insert([
        ['id' => 1, 'full_name' => 'Ana Cliente', 'identification_number' => '1001', 'status' => '1'],
        ['id' => 2, 'full_name' => 'Bruno Proveedor', 'identification_number' => '1002', 'status' => '1'],
        ['id' => 3, 'full_name' => 'Carla Cliente Proveedor', 'identification_number' => '1003', 'status' => '1'],
        ['id' => 4, 'full_name' => 'Salud Total EPS', 'identification_number' => '1004', 'status' => '1'],
        ['id' => 5, 'full_name' => 'Daniel Sin Tipo', 'identification_number' => '1005', 'status' => '1'],
        ['id' => 6, 'full_name' => 'Riesgos ARL', 'identification_number' => '1006', 'status' => '1'],
    ]);
    $db->table('shd_third_party_type_links')->insert([
        ['third_party_id' => 1, 'third_party_type_id' => 1, 'deleted_at' => null],
        ['third_party_id' => 2, 'third_party_type_id' => 2, 'deleted_at' => null],
        ['third_party_id' => 3, 'third_party_type_id' => 1, 'deleted_at' => null],
        ['third_party_id' => 3, 'third_party_type_id' => 2, 'deleted_at' => null],
        ['third_party_id' => 4, 'third_party_type_id' => 3, 'deleted_at' => null],
        // Vínculo retirado: el tercero 5 ya no es cliente.
        ['third_party_id' => 5, 'third_party_type_id' => 1, 'deleted_at' => '2026-12-01 00:00:00'],
        ['third_party_id' => 6, 'third_party_type_id' => 4, 'deleted_at' => null],
    ]);
});

/** Ids que deja el filtro por tipo del listado de terceros. */
function typeFilteredIds(array $filters): array
{
    $repository = app(EloquentThirdPartyRepository::class);
    $query = ThirdParty::query();
    (new ReflectionMethod($repository, 'applyThirdPartyTypeFilter'))->invoke($repository, $query, $filters);

    return $query->orderBy('shd_third_parties.id')->pluck('shd_third_parties.id')->map(fn ($id): int => (int) $id)->all();
}

it('filtra el listado por uno o varios códigos, sin importar mayúsculas', function (): void {
    expect(typeFilteredIds(['third_party_type_code' => 'CLIENTE']))->toBe([1, 3])
        ->and(typeFilteredIds(['third_party_type_code' => ['cliente', 'PROVEEDOR']]))->toBe([1, 2, 3])
        ->and(typeFilteredIds(['third_party_type_code' => 'EPS']))->toBe([4]);
});

it('un tipo inactivo sigue trayendo a los terceros que ya lo tienen', function (): void {
    DB::connection('tenant')->table('shd_third_party_types')->where('code', 'PROVEEDOR')->update(['status' => '0']);

    expect(typeFilteredIds(['third_party_type_code' => 'PROVEEDOR']))->toBe([2, 3])
        ->and(array_column(app(SearchThirdPartyOptionsContract::class)->search('proveedor', ['PROVEEDOR']), 'id'))->toBe([2, 3]);
});

it('combina códigos e ids: basta con uno de los tipos', function (): void {
    expect(typeFilteredIds(['third_party_type_code' => 'EPS', 'third_party_type_id' => 2]))->toBe([2, 3, 4]);
});

it('falla cerrado: lista vacía, códigos que no existen o tipos borrados no traen terceros', function (): void {
    expect(typeFilteredIds(['third_party_type_code' => []]))->toBe([])
        ->and(typeFilteredIds(['third_party_type_id' => []]))->toBe([])
        ->and(typeFilteredIds(['third_party_type_code' => 'CONDUCTOR']))->toBe([])
        ->and(typeFilteredIds(['third_party_type_code' => 'ARL']))->toBe([]);
});

it('sin filtro de tipo no filtra', function (): void {
    expect(typeFilteredIds([]))->toBe([1, 2, 3, 4, 5, 6])
        ->and(typeFilteredIds(['third_party_type_code' => null]))->toBe([1, 2, 3, 4, 5, 6]);
});

it('el buscador ofrece solo terceros de los tipos pedidos', function (): void {
    $options = app(SearchThirdPartyOptionsContract::class);
    $ids = fn (array $rows): array => array_column($rows, 'id');

    expect($ids($options->search('cliente', ['CLIENTE'])))->toBe([1, 3])
        ->and($ids($options->search('cliente', ['PROVEEDOR'])))->toBe([3])
        ->and($ids($options->search('salud', ['eps'])))->toBe([4])
        ->and($ids($options->search('cliente')))->toBe([1, 3])
        ->and($options->search('cliente', []))->toBe([])
        ->and($options->search('cliente', ['CONDUCTOR']))->toBe([]);
});

it('la ruta limita los tipos: el navegador no puede pedir otros', function (): void {
    Route::get('/test/entities/search', [ThirdPartySearchController::class, 'search'])
        ->defaults('third_party_types', ['EPS', 'ARL']);
    Route::get('/test/all/search', [ThirdPartySearchController::class, 'search']);

    $ids = fn (string $url): array => array_column($this->getJson($url)->assertOk()->json('data'), 'id');

    // Sin tipos en la petición: los de la ruta.
    expect($ids('/test/entities/search?q=salud'))->toBe([4])
        // Pide uno de la ruta: ese.
        ->and($ids('/test/entities/search?q=salud&types[]=EPS'))->toBe([4])
        // Pide uno fuera de la ruta: nada.
        ->and($ids('/test/entities/search?q=cliente&types[]=CLIENTE'))->toBe([])
        // Ruta sin límite: busca en todos, o en los tipos que pida.
        ->and($ids('/test/all/search?q=cliente'))->toBe([1, 3])
        ->and($ids('/test/all/search?q=cliente&types[]=PROVEEDOR'))->toBe([3]);
});

it('dice cuáles de unos terceros tienen alguno de unos tipos', function (): void {
    $filter = app(FilterThirdPartiesByTypeContract::class);

    expect($filter->idsWithTypes([1, 2, 4, 5], ['CLIENTE']))->toBe([1])
        ->and(collect($filter->idsWithTypes([1, 2, 3], ['cliente', 'PROVEEDOR']))->sort()->values()->all())->toBe([1, 2, 3])
        ->and($filter->idsWithTypes([4], ['BANCO']))->toBe([])
        ->and($filter->idsWithTypes([6], ['ARL']))->toBe([])
        ->and($filter->idsWithTypes([1], []))->toBe([]);
});
