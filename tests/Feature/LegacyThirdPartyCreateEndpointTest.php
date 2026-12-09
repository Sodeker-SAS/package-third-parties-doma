<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\Tests\Support\FakeSharedCatalog;
use Sodeker\ThirdParties\Tests\Support\FakeThirdPartyForms;
use Sodeker\ThirdParties\ThirdParties\Application\Services\StoreThirdPartyFromPreparedService;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\LegislationType;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\LegislationTypeStatus;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

/**
 * POST api/v1/third-parties/create (obsoleto, solo FileMaker): recibe el mismo
 * cuerpo de antes y responde con el mismo formato, pero valida y guarda con el
 * flujo de /store (DOMA-183), y avisa que el endpoint dejará de funcionar.
 *
 * Catálogos en memoria: tipo de tercero '01' (sin obligatorios) y '05' (exige
 * dirección y correo); tipo de identificación '13' (7); país '249' (2);
 * responsabilidad O-13 (4); tipo de correo '01' (9); legislación NIIF (3);
 * personas PN (1) y PJ (2).
 */
beforeEach(function () {
    // Las rutas del API se cargan sin auth.api ni tenant.api, que viven en Suite.
    Route::prefix('api/v1')->group(dirname(__DIR__, 2).'/src/ThirdParties/Infrastructure/Http/Routes/api.php');

    $this->app->instance(SharedCatalogRepositoryInterface::class, new FakeSharedCatalog(
        thirdPartyTypes: ['01' => 1, '05' => 5],
        identificationTypes: ['13' => 7, '31' => 8],
        countries: ['249' => 2],
        taxRegimeTypes: ['O-13' => ['id' => 4, 'description' => 'Gran contribuyente']],
        emailTypes: ['01' => 9],
    ));
    $this->app->instance(ResolveThirdPartyFormsContract::class, new FakeThirdPartyForms(['01' => [], '05' => ['address', 'emails']]));

    $legislation = Mockery::mock(LegislationTypeRepositoryInterface::class);
    $legislation->shouldReceive('findByNameOrCode')->andReturnUsing(fn (string $code) => $code === 'NIIF'
        ? new LegislationType(3, 'uuid-legislacion', 'NIIF', 'NIIF', LegislationTypeStatus::from('1'), 'actor', 'actor', new DateTimeImmutable, new DateTimeImmutable)
        : null);
    $this->app->instance(LegislationTypeRepositoryInterface::class, $legislation);

    $this->thirdParties = Mockery::mock(ThirdPartyRepositoryInterface::class);
    $this->thirdParties->shouldReceive('findStatusesByIdentificationNumbers')->andReturn([])->byDefault();
    $this->app->instance(ThirdPartyRepositoryInterface::class, $this->thirdParties);

    // Lo que llega a guardarse, ya validado y resuelto a ids.
    $this->stored = [];
    $store = Mockery::mock(StoreThirdPartyFromPreparedService::class);
    $store->shouldReceive('execute')->andReturnUsing(function (array $data) {
        $this->stored[] = $data;

        return ['id' => 1, 'search_name' => (string) $data['search_name']];
    })->byDefault();
    $this->app->instance(StoreThirdPartyFromPreparedService::class, $store);
});

function legacyThirdPartyPayload(array $overrides = []): array
{
    return [
        'third_party' => array_merge([
            'identification_number' => '1234567',
            'identification_type' => '13',
            'issuance_city' => null,
            'third_party_types' => ['01'],
            'country' => '249',
            'legislation_type' => 'NIIF',
            'tax_regime_types' => ['0-13'],
            'taxpayer_type' => 'PN',
            'vat_responsibility' => '2',
            'first_name' => 'Ana',
            'first_last_name' => 'Rojas',
            'address' => 'Calle 1',
            'phone_code' => '57',
            'phone_number' => '3001234567',
            'emails' => [['email_type' => '01', 'email' => 'ana@proveedor.co']],
        ], $overrides),
        'created_by' => str_repeat('A', 26),
    ];
}

/** El tercero tal como queda guardado, para la respuesta. */
function legacyCreatedThirdParty(): ThirdParty
{
    return ThirdParty::create(
        1, 'uuid-tercero', 7, 2, null, null, null, [4], 1, '2', 3, '1234567', null,
        'Ana', null, 'Rojas', null, 'Ana Rojas', null, '1234567 - Ana Rojas',
        'Calle 1', '57', '3001234567', null, null, ThirdPartyStatus::Active, [], 'actor',
    );
}

it('mantiene la ruta create con su acción, separada de store', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes());
    $create = $routes->first(fn ($route) => $route->uri() === 'api/v1/third-parties/create' && in_array('POST', $route->methods(), true));
    $store = $routes->first(fn ($route) => $route->uri() === 'api/v1/third-parties/store' && in_array('POST', $route->methods(), true));

    expect($create?->getActionMethod())->toBe('storeFromCatalogLegacy')
        ->and($store?->getActionMethod())->toBe('storeFromCatalog');
});

it('crea el tercero con el flujo de store y responde con el contrato anterior', function () {
    $this->thirdParties->shouldReceive('findByIdentificationNumber')->with('900123456')->andReturn(legacyCreatedThirdParty());
    $this->thirdParties->shouldReceive('findByUuid')->with('uuid-tercero')->andReturn(legacyCreatedThirdParty());

    $response = $this->postJson('/api/v1/third-parties/create', legacyThirdPartyPayload([
        'identification_type' => '31',
        'identification_number' => '900123456',
        'dv' => '8',
        'company_name' => 'Proveedor SAS',
        'first_name' => null,
        'first_last_name' => null,
        'taxpayer_type' => 'PJ',
    ]));

    $response->assertCreated()
        ->assertHeader('Deprecation', 'true')
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Tercero creado exitosamente')
        ->assertJsonPath('data.was_created', true)
        ->assertJsonPath('deprecation.replacement', 'POST /api/v1/third-parties/store')
        ->assertJsonStructure([
            'data' => ['third_party' => [
                'identification_number', 'dv', 'identification_type', 'full_name', 'company_name',
                'first_name', 'other_names', 'first_last_name', 'second_last_name', 'country',
                'region', 'city', 'issuance_city', 'third_party_types', 'tax_regime_type',
                'taxpayer_type', 'legislation_type', 'vat_responsibility', 'address', 'phone_code',
                'phone_number', 'contact_phone_code', 'contact_phone_number', 'status',
            ]],
            'deprecation' => ['message', 'replacement', 'data_changes', 'notices'],
        ]);

    expect($this->stored)->toHaveCount(1)
        ->and($this->stored[0])->toMatchArray([
            'identification_number' => '900123456',
            'company_name' => 'Proveedor SAS',
            'taxpayer_type_id' => 2,
            'tax_regime_type_id' => [4],
            'legislation_type_id' => 3,
            'vat_responsibility' => '2',
            'third_party_types' => [1],
        ])
        ->and($response->json('deprecation.notices'))->toBe([
            'Las responsabilidades enviadas como 0-xx se guardaron con el código de la DIAN, O-xx (por ejemplo, O-13).',
        ]);
});

it('sin PN ni PJ deja la persona sin determinar y lo avisa', function () {
    $this->thirdParties->shouldReceive('findByIdentificationNumber')->andReturn(legacyCreatedThirdParty());
    $this->thirdParties->shouldReceive('findByUuid')->andReturn(legacyCreatedThirdParty());

    $response = $this->postJson('/api/v1/third-parties/create', legacyThirdPartyPayload([
        'issuance_city' => '05001',
        'taxpayer_type' => 'Contribuyente',
        'tax_regime_types' => ['O-13'],
    ]));

    // 05001 no está en el catálogo: falla la ciudad, no la persona.
    $response->assertStatus(422)
        ->assertJsonPath('errors', ['Ciudad de emisión no encontrada: 05001'])
        ->assertJsonPath('deprecation.notices', [
            'taxpayer_type «Contribuyente» no es PN ni PJ: se ignoró y el tercero quedó con la persona sin determinar.',
        ]);

    $response = $this->postJson('/api/v1/third-parties/create', legacyThirdPartyPayload([
        'identification_type' => '31',
        'identification_number' => '900123456',
        'dv' => '8',
        'company_name' => 'Proveedor SAS',
        'first_name' => null,
        'first_last_name' => null,
        'taxpayer_type' => null,
        'tax_regime_types' => ['O-13'],
    ]));

    $response->assertCreated();

    expect($this->stored[0]['taxpayer_type_id'] ?? null)->toBeNull()
        ->and($response->json('deprecation.notices'))->toBe([
            'No se envió taxpayer_type: el tercero quedó con la persona sin determinar (antes se deducía del tipo de identificación).',
        ]);
});

it('acepta el tipo de persona por su nombre', function () {
    $this->thirdParties->shouldReceive('findByIdentificationNumber')->andReturn(legacyCreatedThirdParty());
    $this->thirdParties->shouldReceive('findByUuid')->andReturn(legacyCreatedThirdParty());

    $this->postJson('/api/v1/third-parties/create', legacyThirdPartyPayload([
        'identification_type' => '31',
        'identification_number' => '900123456',
        'dv' => '8',
        'company_name' => 'Proveedor SAS',
        'first_name' => null,
        'first_last_name' => null,
        'taxpayer_type' => 'Persona Jurídica',
        'tax_regime_types' => ['O-13'],
    ]))->assertCreated()->assertJsonPath('deprecation.notices', []);

    expect($this->stored[0]['taxpayer_type_id'])->toBe(2);
});

it('exige lo que pide la configuración del tipo de tercero, como store', function () {
    $response = $this->postJson('/api/v1/third-parties/create', legacyThirdPartyPayload([
        'identification_type' => '31',
        'identification_number' => '900123456',
        'dv' => '8',
        'company_name' => 'Proveedor SAS',
        'first_name' => null,
        'first_last_name' => null,
        'third_party_types' => ['05'],
        'address' => null,
        'emails' => [],
        'tax_regime_types' => ['O-13'],
    ]));

    $response->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Error de validación')
        ->assertJsonPath('errors', ['The dirección field is required.', 'Debe asignar al menos un correo con su tipo.'])
        ->assertHeader('Deprecation', 'true');

    expect($this->stored)->toBe([]);
});

it('aplica las reglas de store según el tipo de identificación', function () {
    // La cédula exige ciudad de expedición, como en store.
    $this->postJson('/api/v1/third-parties/create', legacyThirdPartyPayload())
        ->assertStatus(422)
        ->assertJsonPath('errors', ['La ciudad de expedición es obligatoria para este tipo de identificación.']);

    expect($this->stored)->toBe([]);
});

it('rechaza como error un tercero activo ya existente', function () {
    $this->thirdParties->shouldReceive('findStatusesByIdentificationNumbers')
        ->andReturn(['900123456' => ['status' => '1', 'search_name' => '900123456 - Proveedor SAS']]);

    $this->postJson('/api/v1/third-parties/create', legacyThirdPartyPayload([
        'identification_type' => '31',
        'identification_number' => '900123456',
        'dv' => '8',
        'company_name' => 'Proveedor SAS',
        'first_name' => null,
        'first_last_name' => null,
        'tax_regime_types' => ['O-13'],
    ]))
        ->assertStatus(422)
        ->assertJsonPath('errors', ['El tercero ya existe con identificación: 900123456'])
        ->assertJsonMissingPath('data');

    expect($this->stored)->toBe([]);
});

it('responde 422 con la lista de errores si falta third_party', function () {
    $this->postJson('/api/v1/third-parties/create', [])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Error de validación');
});
