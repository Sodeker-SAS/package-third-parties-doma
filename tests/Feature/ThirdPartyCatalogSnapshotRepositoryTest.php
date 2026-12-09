<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentThirdPartyCatalogSnapshotRepository;

/**
 * Lo que la actualización por lotes compara contra lo enviado: lo tributario sale
 * del perfil tributario vigente (DOMA-183), no de columnas del tercero.
 */
beforeEach(function () {
    $schema = Schema::connection('tenant');

    foreach (['shd_identification_types', 'shd_countries', 'shd_regions', 'shd_cities', 'shd_legislation_types', 'shd_third_party_types', 'shd_tax_regime_types', 'shd_email_types'] as $table) {
        $schema->create($table, function (Blueprint $t): void {
            $t->id();
            $t->string('code')->nullable();
            $t->softDeletes();
        });
    }
    $schema->create('shd_third_parties', function (Blueprint $t): void {
        $t->id();
        $t->string('uuid');
        $t->unsignedBigInteger('identification_type_id')->nullable();
        $t->unsignedBigInteger('country_id')->nullable();
        $t->unsignedBigInteger('region_id')->nullable();
        $t->unsignedBigInteger('city_id')->nullable();
        $t->unsignedBigInteger('issuance_city_id')->nullable();
        $t->string('identification_number');
        $t->string('dv')->nullable();
        foreach (['first_name', 'other_names', 'first_last_name', 'second_last_name', 'company_name', 'full_name', 'search_name', 'address', 'phone_code', 'phone_number', 'contact_phone_code', 'contact_phone_number'] as $column) {
            $t->string($column)->nullable();
        }
        $t->string('status');
        $t->softDeletes();
    });
    $schema->create('shd_third_party_tax_profiles', function (Blueprint $t): void {
        $t->id();
        $t->unsignedBigInteger('third_party_id');
        $t->unsignedBigInteger('taxpayer_type_id')->nullable();
        $t->string('vat_responsibility')->nullable();
        $t->unsignedBigInteger('legislation_type_id')->nullable();
        $t->date('valid_from')->nullable();
        $t->date('valid_to')->nullable();
        $t->softDeletes();
    });
    $schema->create('shd_third_party_type_links', function (Blueprint $t): void {
        $t->id();
        $t->unsignedBigInteger('third_party_id');
        $t->unsignedBigInteger('third_party_type_id');
        $t->softDeletes();
    });
    $schema->create('shd_third_party_tax_regimes_links', function (Blueprint $t): void {
        $t->id();
        $t->unsignedBigInteger('third_party_id');
        $t->unsignedBigInteger('tax_regime_type_id');
        $t->date('valid_from')->nullable();
        $t->date('valid_to')->nullable();
        $t->softDeletes();
    });
    $schema->create('shd_emails', function (Blueprint $t): void {
        $t->id();
        $t->string('description');
        $t->softDeletes();
    });
    $schema->create('shd_third_party_emails_links', function (Blueprint $t): void {
        $t->id();
        $t->unsignedBigInteger('third_party_id');
        $t->unsignedBigInteger('email_id');
        $t->unsignedBigInteger('email_type_id');
        $t->softDeletes();
    });

    $db = DB::connection('tenant');
    $db->table('shd_identification_types')->insert(['id' => 7, 'code' => '31']);
    $db->table('shd_countries')->insert(['id' => 2, 'code' => '169']);
    $db->table('shd_legislation_types')->insert([['id' => 3, 'code' => 'NIIF'], ['id' => 4, 'code' => 'PYMES']]);
    $db->table('shd_third_party_types')->insert(['id' => 1, 'code' => '01']);
    $db->table('shd_tax_regime_types')->insert([['id' => 11, 'code' => 'O-13'], ['id' => 12, 'code' => 'O-15'], ['id' => 13, 'code' => 'O-47']]);
    $db->table('shd_third_parties')->insert([
        'id' => 1, 'uuid' => 'UUID-1', 'identification_type_id' => 7, 'country_id' => 2,
        'identification_number' => '900123456', 'dv' => '8', 'company_name' => 'Proveedor SAS',
        'full_name' => 'Proveedor SAS', 'search_name' => '900123456 - Proveedor SAS', 'status' => '1',
    ]);
    $db->table('shd_third_party_type_links')->insert(['third_party_id' => 1, 'third_party_type_id' => 1]);

    // Versión cerrada y versión vigente del perfil.
    $db->table('shd_third_party_tax_profiles')->insert([
        ['third_party_id' => 1, 'taxpayer_type_id' => 1, 'vat_responsibility' => '2', 'legislation_type_id' => 4, 'valid_from' => '2024-01-01', 'valid_to' => '2025-12-31'],
        ['third_party_id' => 1, 'taxpayer_type_id' => 2, 'vat_responsibility' => '1', 'legislation_type_id' => 3, 'valid_from' => '2026-01-01', 'valid_to' => null],
    ]);

    // Responsabilidades: una vigente, una vencida y una que aún no empieza.
    $db->table('shd_third_party_tax_regimes_links')->insert([
        ['third_party_id' => 1, 'tax_regime_type_id' => 11, 'valid_from' => '2024-01-01', 'valid_to' => null],
        ['third_party_id' => 1, 'tax_regime_type_id' => 12, 'valid_from' => '2024-01-01', 'valid_to' => '2024-12-31'],
        ['third_party_id' => 1, 'tax_regime_type_id' => 13, 'valid_from' => '2999-01-01', 'valid_to' => null],
    ]);
});

it('toma lo tributario de la versión vigente del perfil tributario', function () {
    $snapshot = (new EloquentThirdPartyCatalogSnapshotRepository)->findByIdentificationNumbers(['900123456'])['900123456'];

    expect($snapshot->catalog)->toMatchArray([
        'identification_type' => '31',
        'country' => '169',
        'legislation_type' => 'NIIF',
        'vat_responsibility' => '1',
        'third_party_types' => ['01'],
    ])
        ->and($snapshot->resolved)->toMatchArray([
            'taxpayer_type_id' => 2,
            'legislation_type_id' => 3,
            'vat_responsibility' => '1',
        ]);
});

it('compara solo las responsabilidades vigentes hoy', function () {
    $snapshot = (new EloquentThirdPartyCatalogSnapshotRepository)->findByIdentificationNumbers(['900123456'])['900123456'];

    expect($snapshot->catalog['tax_regime_types'])->toBe(['O-13'])
        ->and($snapshot->resolved['tax_regime_type_id'])->toBe([11]);
});
