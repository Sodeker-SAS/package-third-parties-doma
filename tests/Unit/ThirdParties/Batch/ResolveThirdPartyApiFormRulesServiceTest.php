<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Sodeker\ThirdParties\Tests\Support\FakeThirdPartyForms;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyApiFormRulesService;

/**
 * Formularios de prueba de los tipos de tercero (DOMA-183: lo obligatorio sale
 * del catálogo de formularios, no de los flags req_*):
 *  - '01' no exige nada configurable.
 *  - '02' exige dirección y correo.
 *  - '03' exige todos los campos configurables.
 */
function makeApiRulesService(): ResolveThirdPartyApiFormRulesService
{
    return new ResolveThirdPartyApiFormRulesService(new FakeThirdPartyForms([
        '01' => [],
        '02' => ['address', 'emails'],
        '03' => array_values(ResolveThirdPartyApiFormRulesService::REQUIRABLE_FIELDS),
    ]));
}

/**
 * Valida el tercero y devuelve las llaves con error.
 *
 * @param  array<string, mixed>  $thirdParty
 * @return list<string>
 */
function apiRulesErrors(array $thirdParty, bool $import = false): array
{
    $service = makeApiRulesService();
    $validator = Validator::make(
        $thirdParty,
        $service->execute($thirdParty, $import),
        $service->messages(),
        $service->attributes(),
    );

    return array_values($validator->errors()->keys());
}

it('exige al menos un tipo de tercero', function () {
    expect(apiRulesErrors(['company_name' => 'Proveedor X']))->toContain('third_party_types')
        ->and(apiRulesErrors(['third_party_types' => [], 'company_name' => 'Proveedor X']))->toContain('third_party_types');
});

it('en una importación el tipo es opcional: sin tipo exige solo los obligatorios base', function () {
    expect(apiRulesErrors(['company_name' => 'Proveedor X'], import: true))->toBe([])
        ->and(apiRulesErrors(['third_party_types' => [], 'company_name' => 'Proveedor X'], import: true))->toBe([])
        ->and(apiRulesErrors([], import: true))->toBe(['company_name']);
});

it('solo en una importación acepta el estado del tercero', function () {
    $base = ['company_name' => 'Proveedor X'];

    expect(apiRulesErrors($base + ['status' => '0'], import: true))->toBe([])
        ->and(apiRulesErrors($base + ['status' => '5'], import: true))->toBe(['status'])
        ->and(makeApiRulesService()->execute(['third_party_types' => ['01']] + $base))->not->toHaveKey('status');
});

it('en una importación con tipo exige los obligatorios de sus formularios', function () {
    expect(apiRulesErrors(['third_party_types' => ['02'], 'company_name' => 'Proveedor X'], import: true))
        ->toEqualCanonicalizing(['address', 'emails']);
});

it('con un tipo sin obligatorios solo exige la razón social o el nombre', function () {
    expect(apiRulesErrors(['third_party_types' => ['01'], 'company_name' => 'Proveedor X']))->toBe([]);
});

it('sin tipo de identificación exige razón social, o nombre y apellido', function () {
    $base = ['third_party_types' => ['01']];

    expect(apiRulesErrors($base))->toBe(['company_name'])
        ->and(apiRulesErrors($base + ['first_name' => 'Ana']))->toBe(['first_last_name'])
        ->and(apiRulesErrors($base + ['first_last_name' => 'Ruiz']))->toBe(['first_name'])
        ->and(apiRulesErrors($base + ['first_name' => 'Ana', 'first_last_name' => 'Ruiz']))->toBe([])
        // full_name ya no es un nombre válido: se calcula, no se recibe.
        ->and(apiRulesErrors($base + ['full_name' => 'Proveedor X']))->toBe(['company_name']);
});

it('exige los campos configurados en el tipo de tercero', function () {
    $errors = apiRulesErrors(['third_party_types' => ['02'], 'company_name' => 'Proveedor X']);

    expect($errors)->toEqualCanonicalizing(['address', 'emails']);
});

it('combina por unión los obligatorios de varios tipos', function () {
    $errors = apiRulesErrors(['third_party_types' => ['01', '03'], 'company_name' => 'Proveedor X']);

    expect($errors)->toEqualCanonicalizing([
        'identification_type',
        'country',
        'legislation_type',
        'vat_responsibility',
        'address',
        'phone_number',
        'emails',
        'tax_regime_types',
    ]);
});

it('exige correos y régimen no vacíos cuando son obligatorios', function () {
    $errors = apiRulesErrors([
        'third_party_types' => ['03'],
        'identification_type' => '31',
        'identification_number' => '900123456',
        'dv' => '8',
        'company_name' => 'Empresa SAS',
        'country' => '249',
        'legislation_type' => '01',
        'vat_responsibility' => '1',
        'address' => 'Calle 1',
        'phone_number' => '3000000000',
        'emails' => [],
        'tax_regime_types' => [],
    ]);

    expect($errors)->toEqualCanonicalizing(['emails', 'tax_regime_types']);
});

it('valida que cada fila de correo enviada esté completa aunque no sea obligatoria', function () {
    $errors = apiRulesErrors([
        'third_party_types' => ['01'],
        'company_name' => 'Proveedor X',
        'emails' => [['email_type' => '01', 'email' => 'no-es-correo']],
    ]);

    expect($errors)->toBe(['emails.0.email']);
});

it('con NIT exige número, DV y razón social, pero no lugar de expedición', function () {
    $errors = apiRulesErrors(['third_party_types' => ['01'], 'identification_type' => '31']);

    expect($errors)->toEqualCanonicalizing(['identification_number', 'dv', 'company_name']);
});

it('con cédula exige número, nombres, apellidos y lugar de expedición', function () {
    $errors = apiRulesErrors(['third_party_types' => ['01'], 'identification_type' => '13']);

    expect($errors)->toEqualCanonicalizing(['identification_number', 'first_name', 'first_last_name', 'issuance_city']);
});

it('con pasaporte no exige lugar de expedición', function () {
    $errors = apiRulesErrors([
        'third_party_types' => ['01'],
        'identification_type' => '41',
        'identification_number' => 'AB123',
        'first_name' => 'Ana',
        'first_last_name' => 'Pérez',
    ]);

    expect($errors)->toBe([]);
});

it('con país Colombia exige departamento y ciudad (por código o por *_id)', function () {
    $base = ['third_party_types' => ['01'], 'company_name' => 'Proveedor X'];

    expect(apiRulesErrors($base + ['country' => '169']))->toEqualCanonicalizing(['region', 'city'])
        // Por nombre no se exigen: la API nunca lo hizo y exigirlo rompería integraciones.
        ->and(apiRulesErrors($base + ['country' => 'Colombia']))->toBe([])
        ->and(apiRulesErrors($base + ['country' => '169', 'region_id' => '11', 'city_id' => '11001']))->toBe([])
        ->and(apiRulesErrors($base + ['country' => '249']))->toBe([]);
});

it('rechaza una responsabilidad de IVA fuera del catálogo', function () {
    expect(apiRulesErrors([
        'third_party_types' => ['01'],
        'company_name' => 'Proveedor X',
        'vat_responsibility' => '9',
    ]))->toBe(['vat_responsibility']);
});

it('rechaza letras en el número de los tipos de identificación numéricos', function () {
    $base = ['third_party_types' => ['01'], 'first_name' => 'Ana', 'first_last_name' => 'Ruiz', 'issuance_city' => '11001'];

    expect(apiRulesErrors($base + ['identification_type' => '13', 'identification_number' => '10A07B']))->toBe(['identification_number'])
        // Los separadores que el formateador limpia se siguen aceptando.
        ->and(apiRulesErrors($base + ['identification_type' => '13', 'identification_number' => '1.020.304']))->toBe([])
        ->and(apiRulesErrors($base + ['identification_type' => '13', 'identification_number' => ' 1020 304 ']))->toBe([]);
});

it('acepta letras en pasaporte, documento extranjero y NIT de otro país', function () {
    $base = ['third_party_types' => ['01'], 'first_name' => 'John', 'first_last_name' => 'Doe'];

    foreach (['41', '42', '50'] as $type) {
        expect(apiRulesErrors($base + ['identification_type' => $type, 'identification_number' => 'AB-12345', 'issuance_city' => '11001']))->toBe([]);
    }
});

it('acepta el tipo de persona PN o PJ y rechaza cualquier otro valor', function () {
    $base = ['third_party_types' => ['01'], 'company_name' => 'Proveedor X'];

    expect(apiRulesErrors($base + ['taxpayer_type' => 'PN']))->toBe([])
        ->and(apiRulesErrors($base + ['taxpayer_type' => 'pj']))->toBe([])
        ->and(apiRulesErrors($base))->toBe([])
        ->and(apiRulesErrors($base + ['taxpayer_type' => 'Persona natural']))->toBe(['taxpayer_type']);
});
