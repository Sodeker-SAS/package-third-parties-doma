<?php

declare(strict_types=1);

use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyUpdateChanges;

it('no ve cambio cuando el texto solo difiere en mayúsculas o espacios', function () {
    $changes = ThirdPartyUpdateChanges::between(
        ['first_name' => 'JUAN', 'address' => 'Calle 10 # 5-20'],
        ['first_name' => ' juan ', 'address' => 'calle  10   # 5-20'],
        ['first_name', 'address'],
    );

    expect($changes)->toBe([]);
});

it('reporta el texto que cambia con su valor anterior y el nuevo', function () {
    $changes = ThirdPartyUpdateChanges::between(
        ['address' => 'Calle 10', 'phone_number' => '3001234567'],
        ['address' => '  Carrera 7 ', 'phone_number' => '3001234567'],
        ['address', 'phone_number'],
    );

    expect($changes)->toBe(['address' => ['old' => 'Calle 10', 'new' => 'Carrera 7']]);
});

it('trata como iguales el vacío, el null y el texto en blanco', function () {
    $changes = ThirdPartyUpdateChanges::between(
        ['other_names' => null, 'phone_code' => '', 'vat_responsibility' => null],
        ['other_names' => '', 'phone_code' => '  ', 'vat_responsibility' => ''],
        ['other_names', 'phone_code', 'vat_responsibility'],
    );

    expect($changes)->toBe([]);
});

it('compara los ids de catálogo como enteros y el 0 como vacío', function () {
    $changes = ThirdPartyUpdateChanges::between(
        ['country_id' => 2, 'region_id' => 0, 'city_id' => 15, 'legislation_type_id' => null],
        ['country_id' => '2', 'region_id' => null, 'city_id' => 16, 'legislation_type_id' => 3],
        ['country_id', 'region_id', 'city_id', 'legislation_type_id'],
    );

    expect($changes)->toBe([
        'city_id' => ['old' => 15, 'new' => 16],
        'legislation_type_id' => ['old' => null, 'new' => 3],
    ]);
});

it('compara la responsabilidad de IVA como texto exacto', function () {
    $changes = ThirdPartyUpdateChanges::between(
        ['vat_responsibility' => '0'],
        ['vat_responsibility' => '1'],
        ['vat_responsibility'],
    );

    expect($changes)->toBe(['vat_responsibility' => ['old' => '0', 'new' => '1']]);
});

it('compara los regímenes como conjunto y los reemplaza', function () {
    expect(ThirdPartyUpdateChanges::between(
        ['tax_regime_type_id' => [4, 2]],
        ['tax_regime_type_id' => [2, 4, 4]],
        ['tax_regime_type_id'],
    ))->toBe([]);

    expect(ThirdPartyUpdateChanges::between(
        ['tax_regime_type_id' => [2, 4]],
        ['tax_regime_type_id' => [5]],
        ['tax_regime_type_id'],
    ))->toBe(['tax_regime_type_id' => ['old' => [2, 4], 'new' => [5]]]);
});

it('solo agrega tipos de tercero: nunca quita los que ya tiene', function () {
    expect(ThirdPartyUpdateChanges::between(
        ['third_party_types' => [1, 3]],
        ['third_party_types' => [3]],
        ['third_party_types'],
    ))->toBe([]);

    expect(ThirdPartyUpdateChanges::between(
        ['third_party_types' => [3, 1]],
        ['third_party_types' => [5, 3]],
        ['third_party_types'],
    ))->toBe(['third_party_types' => ['old' => [1, 3], 'new' => [1, 3, 5]]]);
});

it('solo agrega correos: compara el par tipo y correo sin distinguir mayúsculas', function () {
    $current = ['emails' => [['emailTypeId' => 1, 'emailValue' => 'Pagos@Acme.co']]];

    expect(ThirdPartyUpdateChanges::between(
        $current,
        ['emails' => [['emailTypeId' => 1, 'emailValue' => ' pagos@acme.co ']]],
        ['emails'],
    ))->toBe([]);

    expect(ThirdPartyUpdateChanges::between(
        $current,
        ['emails' => [
            ['emailTypeId' => 2, 'emailValue' => 'pagos@acme.co'],
            ['emailTypeId' => 1, 'emailValue' => 'pagos@acme.co'],
        ]],
        ['emails'],
    ))->toBe(['emails' => [
        'old' => [['emailTypeId' => 1, 'emailValue' => 'Pagos@Acme.co']],
        'new' => [
            ['emailTypeId' => 1, 'emailValue' => 'Pagos@Acme.co'],
            ['emailTypeId' => 2, 'emailValue' => 'pagos@acme.co'],
        ],
    ]]);
});

it('solo compara los campos que se le piden', function () {
    $changes = ThirdPartyUpdateChanges::between(
        ['address' => 'Calle 10', 'city_id' => 15],
        ['address' => 'Carrera 7', 'city_id' => null],
        ['address'],
    );

    expect($changes)->toBe(['address' => ['old' => 'Calle 10', 'new' => 'Carrera 7']]);
});
