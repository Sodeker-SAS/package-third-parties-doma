<?php

declare(strict_types=1);

use Sodeker\ThirdParties\Tests\Support\FakeSharedCatalog;
use Sodeker\ThirdParties\Tests\Support\FakeThirdPartyForms;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyApiFormRulesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\PrepareThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ResolveThirdPartyCatalogCodesService;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ValidateThirdPartyTaxRegimeTypesCombinationService;

/**
 * Validación completa del tercero (reglas + catálogos) con catálogos en memoria.
 * Los mensajes por defecto del validador salen en inglés: el paquete se prueba
 * sin las traducciones de la app.
 *
 * Catálogo: tipo '01' sin obligatorios y tipo '05' que exige dirección y correo;
 * país '249' (no Colombia); responsabilidades '48' y 'O-13'; tipo de correo '01';
 * personas PN (1) y PJ (2).
 */
/** @param  array<int, string>  $inactiveTypes  tipos inactivos: id => descripción */
function makeCentralThirdPartyValidator(array $inactiveTypes = []): ValidateThirdPartyFromCatalogService
{
    $catalogs = new FakeSharedCatalog(
        thirdPartyTypes: ['01' => 1, '05' => 5],
        countries: ['249' => 2],
        taxRegimeTypes: ['48' => ['id' => 4, 'description' => 'Responsable de IVA'], 'O-13' => ['id' => 6, 'description' => 'Gran contribuyente']],
        emailTypes: ['01' => 9],
        inactiveThirdPartyTypes: $inactiveTypes,
    );

    $legislation = Mockery::mock(LegislationTypeRepositoryInterface::class);
    $legislation->shouldReceive('findByNameOrCode')->andReturnNull();

    $thirdParties = Mockery::mock(ThirdPartyRepositoryInterface::class);
    $thirdParties->shouldReceive('findStatusesByIdentificationNumbers')->andReturn([]);

    return new ValidateThirdPartyFromCatalogService(
        new ResolveThirdPartyApiFormRulesService(new FakeThirdPartyForms(['01' => [], '05' => ['address', 'emails']])),
        new PrepareThirdPartyFromCatalogService(
            $thirdParties,
            new ResolveThirdPartyCatalogCodesService($catalogs, $legislation),
            new ValidateThirdPartyTaxRegimeTypesCombinationService($catalogs),
            $catalogs,
        ),
    );
}

it('aprueba un tercero válido y devuelve los datos listos para crear', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['05'],
        'company_name' => 'Proveedor X',
        'country' => '249',
        'tax_regime_types' => ['48'],
        'address' => 'Calle 1',
        'emails' => [['email_type' => '01', 'email' => 'pagos@proveedor.co']],
    ]);

    expect($result->success)->toBeTrue()
        ->and($result->errors)->toBe([])
        ->and($result->prepared)->toMatchArray([
            'third_party_types' => [5],
            'country_id' => 2,
            'tax_regime_type_id' => [4],
            'identification_number' => null,
            'company_name' => 'Proveedor X',
            'search_name' => 'Proveedor X',
            'emails' => [['emailTypeId' => 9, 'emailValue' => 'pagos@proveedor.co']],
        ]);
});

it('acepta la responsabilidad solo con el código de la DIAN, O-xx', function () {
    $validator = makeCentralThirdPartyValidator();
    $thirdParty = ['third_party_types' => ['01'], 'company_name' => 'Proveedor X', 'country' => '249'];

    expect($validator->execute($thirdParty + ['tax_regime_types' => ['O-13']])->prepared['tax_regime_type_id'] ?? null)->toBe([6])
        ->and($validator->execute($thirdParty + ['tax_regime_types' => ['0-13']])->errors)->toContain('Tipo de régimen no encontrado: 0-13');
});

it('junta en una sola lista los errores de reglas y de catálogo', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['05'],
        'company_name' => 'Proveedor X',
        'country' => '999',
        'tax_regime_types' => ['77'],
    ]);

    expect($result->success)->toBeFalse()
        ->and($result->errors)->toBe([
            'The dirección field is required.',
            'Debe asignar al menos un correo con su tipo.',
            'País no encontrado: 999',
            'Tipo de régimen no encontrado: 77',
            'Debe proporcionar al menos un tipo de régimen válido',
        ]);
});

it('no resuelve en catálogo un campo que ya falló sus reglas', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['01'],
        'company_name' => 'Proveedor X',
        'country' => ['169'],
        'emails' => [['email_type' => '01', 'email' => 'no-es-correo']],
    ]);

    expect($result->errors)->toBe([
        'The país field must be a string.',
        'El correo no tiene un formato válido.',
    ]);
});

it('reporta los tipos de tercero que no existen', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['99'],
        'company_name' => 'Proveedor X',
    ]);

    expect($result->errors)->toBe([
        'Tipo de tercero no encontrado: 99',
        'Debe proporcionar al menos un tipo de tercero válido',
    ]);
});

it('no crea un tercero con un tipo inactivo', function () {
    $result = makeCentralThirdPartyValidator([1 => 'Conductor'])->execute([
        'third_party_types' => ['01'],
        'company_name' => 'Proveedor X',
    ]);

    expect($result->success)->toBeFalse()
        ->and($result->errors)->toBe(['El tipo tercero «Conductor» está inactivo: no se puede asignar.']);
});

it('ignora los campos que no son del tercero', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['01'],
        'company_name' => 'Proveedor X',
        'full_name' => 'Inyectado',
        'search_name' => 'Inyectado',
        'status' => '0',
    ]);

    // full_name y search_name siempre se calculan; status siempre nace activo.
    expect($result->prepared)->toMatchArray(['full_name' => 'Proveedor X', 'search_name' => 'Proveedor X', 'status' => '1']);
});

it('toma como texto los códigos que llegan como número JSON', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['05'],
        'company_name' => 'Proveedor X',
        'country' => 249,
        'tax_regime_types' => [48],
        'address' => 'Calle 1',
        'phone_number' => 3001234567,
        'emails' => [['email_type' => 1, 'email' => 'pagos@proveedor.co']],
    ]);

    // Ningún "debe ser texto": solo falla el tipo de correo 1, que no existe en
    // el catálogo simulado (allí es '01').
    expect($result->errors)->toBe([
        'Tipo de correo no encontrado: 1',
        'Debe proporcionar al menos un correo válido con su tipo.',
    ]);
});

it('toma el tipo de persona de taxpayer_type', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['01'],
        'company_name' => 'Proveedor X',
        'taxpayer_type' => 'pj',
    ]);

    expect($result->success)->toBeTrue()
        ->and($result->prepared['taxpayer_type_id'])->toBe(2);
});

it('sin taxpayer_type la persona queda sin determinar, aunque llegue un NIT', function () {
    $result = makeCentralThirdPartyValidator()->execute([
        'third_party_types' => ['01'],
        'company_name' => 'Proveedor X',
    ]);

    expect($result->success)->toBeTrue()
        ->and($result->prepared['taxpayer_type_id'] ?? null)->toBeNull();
});
