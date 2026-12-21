<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\DeleteThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyInUseException;

/*
| Eliminar un tercero: se revisa solo el que el usuario intenta eliminar. Si otro
| registro de la empresa lo usa, no se elimina (se puede inactivar); si no, se
| borra lógicamente. La base de la empresa es un SQLite en memoria.
*/

beforeEach(function (): void {
    $schema = Schema::connection('tenant');
    $schema->create('shd_third_parties', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->timestamps(), $t->softDeletes()]);
    // Tabla del propio tercero: no cuenta como uso.
    $schema->create('shd_third_party_emails_links', fn (Blueprint $t) => [$t->id(), $t->foreignId('third_party_id')->constrained('shd_third_parties'), $t->softDeletes()]);
    // Uso con llave foránea y borrado lógico.
    $schema->create('sat_voucher_details', fn (Blueprint $t) => [$t->id(), $t->foreignId('third_party_id')->nullable()->constrained('shd_third_parties'), $t->softDeletes()]);
    // Uso con llave foránea con otro nombre de columna y sin borrado lógico.
    $schema->create('shd_products', fn (Blueprint $t) => [$t->id(), $t->foreignId('supplier_id')->nullable()->constrained('shd_third_parties')]);
    // Uso sin llave foránea, declarado en la configuración.
    $schema->create('irs_payslip_deliveries', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('third_party_id')->nullable(), $t->unsignedBigInteger('employee_id')->nullable()]);
    // Registros propios del tercero: se borran lógicamente con él; la bitácora (sin borrado lógico) se conserva.
    $schema->create('shd_third_party_type_links', fn (Blueprint $t) => [$t->id(), $t->foreignId('third_party_id')->constrained('shd_third_parties'), $t->softDeletes()]);
    $schema->create('shd_third_party_tax_audit_logs', fn (Blueprint $t) => [$t->id(), $t->foreignId('third_party_id')->constrained('shd_third_parties')]);
    $schema->create('shd_addresses', fn (Blueprint $t) => [$t->id(), $t->string('addressable_type'), $t->unsignedBigInteger('addressable_id'), $t->softDeletes()]);
    // Extensión Empleado: su tabla no cuenta como uso del tercero; lo que apunta al colaborador, sí.
    $schema->create('irs_employees', fn (Blueprint $t) => [$t->id(), $t->foreignId('third_party_id')->constrained('shd_third_parties'), $t->softDeletes()]);
    $schema->create('irs_employees_family_members', fn (Blueprint $t) => [$t->id(), $t->foreignId('employee_id')->constrained('irs_employees'), $t->softDeletes()]);
    $schema->create('irs_contracts', fn (Blueprint $t) => [$t->id(), $t->foreignId('employee_id')->constrained('irs_employees')]);
    $schema->create('irs_novelties', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('employee_id'), $t->softDeletes()]);

    DB::connection('tenant')->table('shd_third_parties')->insert([
        ['id' => 1, 'name' => 'Tercero libre'],
        ['id' => 2, 'name' => 'Tercero en comprobantes'],
        ['id' => 3, 'name' => 'Proveedor de productos'],
        ['id' => 4, 'name' => 'Tercero en desprendibles'],
        ['id' => 5, 'name' => 'Tercero con uso borrado'],
        ['id' => 6, 'name' => 'Colaborador sin usos'],
        ['id' => 7, 'name' => 'Colaborador con contrato'],
        ['id' => 8, 'name' => 'Colaborador con novedad'],
    ]);
    DB::connection('tenant')->table('irs_employees')->insert([
        ['id' => 60, 'third_party_id' => 6],
        ['id' => 70, 'third_party_id' => 7],
        ['id' => 80, 'third_party_id' => 8],
    ]);
});

function eliminarTercero(int $id): void
{
    app()->forgetScopedInstances();
    app(DeleteThirdPartyHandler::class)->handle(new DeleteThirdPartyCommand($id));
}

function terceroEliminado(int $id): bool
{
    return DB::connection('tenant')->table('shd_third_parties')->where('id', $id)->value('deleted_at') !== null;
}

it('elimina lógicamente un tercero que solo tiene datos propios', function (): void {
    DB::connection('tenant')->table('shd_third_party_emails_links')->insert(['third_party_id' => 1]);

    eliminarTercero(1);

    expect(terceroEliminado(1))->toBeTrue()
        ->and(DB::connection('tenant')->table('shd_third_parties')->where('id', 1)->exists())->toBeTrue();
});

it('no elimina un tercero que otro registro referencia con llave foránea', function (int $id, string $table, string $column): void {
    DB::connection('tenant')->table($table)->insert([$column => $id]);

    expect(fn () => eliminarTercero($id))->toThrow(ThirdPartyInUseException::class, 'Tercero en uso, no se puede eliminar.');
    expect(terceroEliminado($id))->toBeFalse();
})->with([
    'comprobantes' => [2, 'sat_voucher_details', 'third_party_id'],
    'proveedor de productos' => [3, 'shd_products', 'supplier_id'],
]);

it('no elimina un tercero referenciado sin llave foránea si la configuración lo declara', function (): void {
    DB::connection('tenant')->table('irs_payslip_deliveries')->insert(['third_party_id' => 4]);

    expect(fn () => eliminarTercero(4))->toThrow(ThirdPartyInUseException::class);
});

it('un uso borrado lógicamente no impide eliminar', function (): void {
    DB::connection('tenant')->table('sat_voucher_details')->insert(['third_party_id' => 5, 'deleted_at' => now()]);

    eliminarTercero(5);

    expect(terceroEliminado(5))->toBeTrue();
});

it('ignora las referencias declaradas cuya tabla no existe en la empresa', function (): void {
    config(['doma-third-parties.usage.extra_references' => ['tut_documents' => ['third_party_id']]]);

    eliminarTercero(1);

    expect(terceroEliminado(1))->toBeTrue();
});

it('al eliminar borra lógicamente los registros propios y la dirección, y conserva la bitácora', function (): void {
    $db = DB::connection('tenant');
    $db->table('shd_third_party_emails_links')->insert(['third_party_id' => 1]);
    $db->table('shd_third_party_type_links')->insert(['third_party_id' => 1]);
    $db->table('shd_third_party_tax_audit_logs')->insert(['third_party_id' => 1]);
    $db->table('shd_addresses')->insert(['addressable_type' => 'third_parties', 'addressable_id' => 1]);

    eliminarTercero(1);

    expect(terceroEliminado(1))->toBeTrue()
        ->and($db->table('shd_third_party_emails_links')->where('third_party_id', 1)->whereNull('deleted_at')->exists())->toBeFalse()
        ->and($db->table('shd_third_party_type_links')->where('third_party_id', 1)->whereNull('deleted_at')->exists())->toBeFalse()
        ->and($db->table('shd_addresses')->where('addressable_id', 1)->whereNull('deleted_at')->exists())->toBeFalse()
        ->and($db->table('shd_third_party_tax_audit_logs')->where('third_party_id', 1)->exists())->toBeTrue();
});

it('elimina un colaborador sin usos junto con su tercero y sus familiares', function (): void {
    $db = DB::connection('tenant');
    $db->table('irs_employees_family_members')->insert(['employee_id' => 60]);

    eliminarTercero(6);

    expect(terceroEliminado(6))->toBeTrue()
        ->and($db->table('irs_employees')->where('id', 60)->value('deleted_at'))->not->toBeNull()
        ->and($db->table('irs_employees_family_members')->where('employee_id', 60)->value('deleted_at'))->not->toBeNull();
});

it('no elimina un colaborador que otro registro usa', function (int $id): void {
    $db = DB::connection('tenant');
    $db->table('irs_contracts')->insert(['employee_id' => 70]);
    $db->table('irs_novelties')->insert(['employee_id' => 80]);

    expect(fn () => eliminarTercero($id))->toThrow(ThirdPartyInUseException::class);
    expect(terceroEliminado($id))->toBeFalse()
        ->and($db->table('irs_employees')->where('third_party_id', $id)->value('deleted_at'))->toBeNull();
})->with([
    'contrato con llave foránea' => [7],
    'novedad sin llave foránea, declarada en la configuración' => [8],
]);

it('una novedad borrada lógicamente no impide eliminar al colaborador', function (): void {
    DB::connection('tenant')->table('irs_novelties')->insert(['employee_id' => 80, 'deleted_at' => now()]);

    eliminarTercero(8);

    expect(terceroEliminado(8))->toBeTrue();
});
