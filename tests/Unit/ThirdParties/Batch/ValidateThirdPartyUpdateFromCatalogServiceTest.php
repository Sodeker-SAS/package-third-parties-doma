<?php

declare(strict_types=1);

use Sodeker\ThirdParties\Tests\Support\FakeSharedCatalog;
use Sodeker\ThirdParties\Tests\Support\FakeThirdPartyForms;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyApiFormRulesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyUpdateFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\PrepareThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ResolveThirdPartyCatalogCodesService;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ValidateThirdPartyTaxRegimeTypesCombinationService;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;

/**
 * Validación de la actualización con catálogos en memoria:
 *  - tipos: PROVEEDOR (3) sin obligatorios, '05' (5) exige dirección y correo;
 *  - países: '249' (2) y Colombia '169' (1);
 *  - departamento '05' (7); ciudades '05001' (15) y '05002' (16);
 *  - responsabilidades '48' (4) y '49' (6); tipos de correo '01' (9) y '02' (10).
 */
/** @param  array<int, string>  $inactiveTypes  tipos inactivos: id => descripción */
function makeThirdPartyUpdateValidator(array $inactiveTypes = []): ValidateThirdPartyUpdateFromCatalogService
{
    $catalogs = new FakeSharedCatalog(
        thirdPartyTypes: ['PROVEEDOR' => 3, '05' => 5],
        countries: ['249' => 2, '169' => 1],
        regions: ['05' => 7],
        cities: ['05001' => 15, '05002' => 16],
        taxRegimeTypes: [
            '48' => ['id' => 4, 'description' => 'Régimen 4'],
            '49' => ['id' => 6, 'description' => 'Régimen 6'],
        ],
        emailTypes: ['01' => 9, '02' => 10],
        inactiveThirdPartyTypes: $inactiveTypes,
    );

    $legislation = Mockery::mock(LegislationTypeRepositoryInterface::class);
    $legislation->shouldReceive('findByNameOrCode')->andReturnNull();

    // La actualización nunca pregunta si el tercero existe: ya lo sabe.
    $thirdParties = Mockery::mock(ThirdPartyRepositoryInterface::class);
    $thirdParties->shouldNotReceive('findStatusesByIdentificationNumbers');

    $catalogCodes = new ResolveThirdPartyCatalogCodesService($catalogs, $legislation);

    return new ValidateThirdPartyUpdateFromCatalogService(
        new ResolveThirdPartyApiFormRulesService(new FakeThirdPartyForms(['PROVEEDOR' => [], '05' => ['address', 'emails']])),
        new PrepareThirdPartyFromCatalogService(
            $thirdParties,
            $catalogCodes,
            new ValidateThirdPartyTaxRegimeTypesCombinationService($catalogs),
            $catalogs,
        ),
        $catalogCodes,
    );
}

/**
 * Persona natural con cédula (13), proveedor, fuera de Colombia, con dirección,
 * teléfono, régimen 48 y un correo de contacto.
 *
 * @param  array<string, mixed>  $catalog
 * @param  array<string, mixed>  $resolved
 */
function updateSnapshot(array $catalog = [], array $resolved = []): ThirdPartyCatalogSnapshot
{
    return new ThirdPartyCatalogSnapshot(
        id: 10,
        uuid: '01KXGNN41YZR67A2AWY53GTP1V',
        identificationNumber: '1020304050',
        active: true,
        catalog: array_merge([
            'identification_type' => '13',
            'identification_number' => '1020304050',
            'dv' => null,
            'first_name' => 'Federico',
            'other_names' => null,
            'first_last_name' => 'Gutierrez',
            'second_last_name' => null,
            'company_name' => null,
            'country' => '249',
            'region' => null,
            'city' => null,
            'issuance_city' => '05002',
            'legislation_type' => null,
            'address' => 'Calle 10',
            'phone_code' => '+57',
            'phone_number' => '3001234567',
            'contact_phone_code' => null,
            'contact_phone_number' => null,
            'vat_responsibility' => '1',
            'third_party_types' => ['PROVEEDOR'],
            'tax_regime_types' => ['48'],
            'emails' => [['email_type' => '01', 'email' => 'pagos@federico.co']],
        ], $catalog),
        resolved: array_merge([
            'identification_type_id' => 3,
            'identification_number' => '1020304050',
            'dv' => null,
            'first_name' => 'Federico',
            'other_names' => null,
            'first_last_name' => 'Gutierrez',
            'second_last_name' => null,
            'company_name' => null,
            'country_id' => 2,
            'region_id' => null,
            'city_id' => null,
            'issuance_city_id' => 16,
            'legislation_type_id' => null,
            'taxpayer_type_id' => 3,
            'address' => 'Calle 10',
            'phone_code' => '+57',
            'phone_number' => '3001234567',
            'contact_phone_code' => null,
            'contact_phone_number' => null,
            'vat_responsibility' => '1',
            'third_party_types' => [3],
            'tax_regime_type_id' => [4],
            'emails' => [['emailId' => 77, 'emailTypeId' => 9, 'emailValue' => 'pagos@federico.co']],
            'full_name' => 'Federico Gutierrez',
            'search_name' => '1020304050 - Federico Gutierrez',
        ], $resolved),
    );
}

it('no ve cambios cuando solo llega la identificación', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_type' => '13',
        'identification_number' => '1020304050',
    ]);

    expect($result->isValid())->toBeTrue()
        ->and($result->hasChanges())->toBeFalse();
});

it('no ve cambios cuando los datos son los mismos con otras mayúsculas y espacios', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'first_name' => 'FEDERICO',
        'first_last_name' => ' gutierrez ',
        'address' => 'calle  10',
        'country' => '249',
        'tax_regime_types' => ['48'],
        'third_party_types' => ['PROVEEDOR'],
        'emails' => [['email_type' => '01', 'email' => 'PAGOS@federico.co']],
    ]);

    expect($result->isValid())->toBeTrue()
        ->and($result->changes)->toBe([]);
});

it('reporta los campos que cambian con su valor anterior y el nuevo', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'address' => 'Carrera 7 # 8-90',
        'phone_number' => '3109876543',
        'vat_responsibility' => '0',
    ]);

    expect($result->errors)->toBe([])
        ->and($result->changes)->toBe([
            'address' => ['old' => 'Calle 10', 'new' => 'Carrera 7 # 8-90'],
            'phone_number' => ['old' => '3001234567', 'new' => '3109876543'],
            'vat_responsibility' => ['old' => '1', 'new' => '0'],
        ]);
});

it('ignora identificación, DV, estado, tipo de contribuyente y nombres calculados', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'identification_type' => '31',
        'dv' => '7',
        'status' => '0',
        'taxpayer_type' => '01',
        'full_name' => 'Otro',
        'search_name' => 'Otro',
    ]);

    expect($result->isValid())->toBeTrue()
        ->and($result->hasChanges())->toBeFalse();
});

it('rechaza un código de catálogo que no existe', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'issuance_city' => '99999',
    ]);

    expect($result->errors)->toBe(['Ciudad de emisión no encontrada: 99999']);
});

it('rechaza un valor con forma inválida', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'vat_responsibility' => '7',
    ]);

    expect($result->errors)->toBe(['La responsabilidad IVA debe ser 0, 1 o 2.']);
});

it('agrega el tipo de tercero sin quitar los que ya tiene', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'third_party_types' => ['05'],
    ]);

    expect($result->errors)->toBe([])
        ->and($result->changes)->toBe(['third_party_types' => ['old' => [3], 'new' => [3, 5]]]);
});

it('no agrega un tipo inactivo que el tercero no tenía', function () {
    $result = makeThirdPartyUpdateValidator([5 => 'Conductor'])->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'third_party_types' => ['05'],
    ]);

    expect($result->errors)->toBe(['El tipo tercero «Conductor» está inactivo: no se puede asignar.']);
});

it('conserva el tipo inactivo que el tercero ya tiene', function () {
    $result = makeThirdPartyUpdateValidator([3 => 'Proveedor'])->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'third_party_types' => ['PROVEEDOR', '05'],
    ]);

    expect($result->errors)->toBe([])
        ->and($result->changes)->toBe(['third_party_types' => ['old' => [3], 'new' => [3, 5]]]);
});

it('exige lo que pide el tipo de tercero nuevo, con lo que el tercero ya tiene', function () {
    $result = makeThirdPartyUpdateValidator()->execute(
        updateSnapshot(['address' => null, 'emails' => []], ['address' => null, 'emails' => []]),
        ['identification_number' => '1020304050', 'third_party_types' => ['05']],
    );

    expect($result->errors)->toBe([
        'The dirección field is required.',
        'Debe asignar al menos un correo con su tipo.',
    ]);
});

it('no bloquea la actualización por lo que el tercero ya incumplía', function () {
    // Ya es tipo 05 sin dirección: ese incumplimiento no es de esta actualización.
    $result = makeThirdPartyUpdateValidator()->execute(
        updateSnapshot(
            ['address' => null, 'third_party_types' => ['05']],
            ['address' => null, 'third_party_types' => [5]],
        ),
        ['identification_number' => '1020304050', 'phone_number' => '3109876543'],
    );

    expect($result->errors)->toBe([])
        ->and(array_keys($result->changes))->toBe(['phone_number']);
});

it('agrega el correo nuevo y conserva los que ya tiene', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'emails' => [['email_type' => '02', 'email' => 'facturas@federico.co']],
    ]);

    expect($result->errors)->toBe([])
        ->and($result->changes)->toBe(['emails' => [
            'old' => [['emailTypeId' => 9, 'emailValue' => 'pagos@federico.co']],
            'new' => [
                ['emailTypeId' => 9, 'emailValue' => 'pagos@federico.co'],
                ['emailTypeId' => 10, 'emailValue' => 'facturas@federico.co'],
            ],
        ]]);
});

it('rechaza un correo nuevo con formato inválido', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'emails' => [['email_type' => '02', 'email' => 'no-es-correo']],
    ]);

    expect($result->errors)->toBe(['El correo no tiene un formato válido.']);
});

it('reemplaza los regímenes', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'tax_regime_types' => ['49'],
    ]);

    expect($result->changes)->toBe(['tax_regime_type_id' => ['old' => [4], 'new' => [6]]]);
});

it('exige departamento y ciudad al pasar a Colombia si el tercero no los tiene', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'country' => '169',
    ]);

    expect($result->errors)->toBe([
        'El departamento/región es obligatorio cuando el país es Colombia (169).',
        'La ciudad es obligatoria cuando el país es Colombia (169).',
    ]);
});

it('cambia la ciudad dentro de Colombia', function () {
    $colombia = updateSnapshot(
        ['country' => '169', 'region' => '05', 'city' => '05001'],
        ['country_id' => 1, 'region_id' => 7, 'city_id' => 15],
    );

    $result = makeThirdPartyUpdateValidator()->execute($colombia, [
        'identification_number' => '1020304050',
        'city' => '05002',
    ]);

    expect($result->errors)->toBe([])
        ->and($result->changes)->toBe(['city_id' => ['old' => 15, 'new' => 16]]);
});

it('quita departamento y ciudad al pasar de Colombia a otro país', function () {
    $colombia = updateSnapshot(
        ['country' => '169', 'region' => '05', 'city' => '05001'],
        ['country_id' => 1, 'region_id' => 7, 'city_id' => 15],
    );

    $result = makeThirdPartyUpdateValidator()->execute($colombia, [
        'identification_number' => '1020304050',
        'country' => '249',
    ]);

    expect($result->errors)->toBe([])
        ->and($result->changes)->toBe([
            'country_id' => ['old' => 1, 'new' => 2],
            'region_id' => ['old' => 7, 'new' => null],
            'city_id' => ['old' => 15, 'new' => null],
        ]);
});

it('conserva departamento y ciudad al reenviar Colombia', function () {
    $colombia = updateSnapshot(
        ['country' => '169', 'region' => '05', 'city' => '05001'],
        ['country_id' => 1, 'region_id' => 7, 'city_id' => 15],
    );

    $result = makeThirdPartyUpdateValidator()->execute($colombia, [
        'identification_number' => '1020304050',
        'country' => '169',
        'address' => 'Carrera 7',
    ]);

    expect($result->errors)->toBe([])
        ->and(array_keys($result->changes))->toBe(['address']);
});

it('acepta la ciudad por city_id y el departamento por region_id', function () {
    $colombia = updateSnapshot(
        ['country' => '169', 'region' => '05', 'city' => '05001'],
        ['country_id' => 1, 'region_id' => 7, 'city_id' => 15],
    );

    $result = makeThirdPartyUpdateValidator()->execute($colombia, [
        'identification_number' => '1020304050',
        'city_id' => '05002',
        'region_id' => '05',
    ]);

    expect($result->errors)->toBe([])
        ->and($result->changes)->toBe(['city_id' => ['old' => 15, 'new' => 16]]);
});

it('entrega los datos deseados ya resueltos para guardar', function () {
    $result = makeThirdPartyUpdateValidator()->execute(updateSnapshot(), [
        'identification_number' => '1020304050',
        'address' => 'Carrera 7',
        'third_party_types' => ['05'],
    ]);

    expect($result->desired)->toMatchArray([
        'address' => 'Carrera 7',
        'third_party_types' => [3, 5],
        'phone_number' => '3001234567',
        'tax_regime_type_id' => [4],
    ]);
});
