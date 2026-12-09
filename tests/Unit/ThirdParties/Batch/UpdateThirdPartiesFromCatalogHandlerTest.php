<?php

declare(strict_types=1);

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartiesFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\UpdateThirdPartiesFromCatalogHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ApplyThirdPartyUpdateService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesUpdateFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyUpdateFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyCatalogSnapshotRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyUpdateValidation;

/**
 * Handler con dobles: todos los números existen y están activos; los de
 * `$changed` tienen cambios, los de `$invalid` errores y el resto no cambia.
 *
 * @param  list<string>  $changed
 * @param  array<string, list<string>>  $invalid
 * @param  list<array{0: string, 1: string}>|null  $applied  [número, actor] de cada actualización guardada
 */
function makeUpdateHandler(array $changed = [], array $invalid = [], ?array &$applied = null, ?int &$transactions = null, ?Throwable $failOnApply = null): UpdateThirdPartiesFromCatalogHandler
{
    $applied = [];
    $transactions = 0;

    $snapshots = Mockery::mock(ThirdPartyCatalogSnapshotRepositoryInterface::class);
    $snapshots->shouldReceive('findByIdentificationNumbers')->andReturnUsing(function (array $numbers) {
        $found = [];
        foreach ($numbers as $number) {
            $found[$number] = new ThirdPartyCatalogSnapshot((int) $number, "U{$number}", $number, true, [], ['search_name' => "{$number} - Antes"]);
        }

        return $found;
    });

    $single = Mockery::mock(ValidateThirdPartyUpdateFromCatalogService::class);
    $single->shouldReceive('execute')->andReturnUsing(function (ThirdPartyCatalogSnapshot $current) use ($changed, $invalid) {
        $number = $current->identificationNumber;
        if (isset($invalid[$number])) {
            return new ThirdPartyUpdateValidation(errors: $invalid[$number]);
        }
        if (in_array($number, $changed, true)) {
            return new ThirdPartyUpdateValidation(changes: ['address' => ['old' => 'a', 'new' => 'b']], current: $current);
        }

        return new ThirdPartyUpdateValidation(current: $current);
    });

    $apply = Mockery::mock(ApplyThirdPartyUpdateService::class);
    $apply->shouldReceive('execute')->andReturnUsing(function (ThirdPartyCatalogSnapshot $current, ThirdPartyUpdateValidation $update, string $actor) use (&$applied, $failOnApply) {
        if ($failOnApply !== null) {
            throw $failOnApply;
        }
        $applied[] = [$current->identificationNumber, $actor];

        return "{$current->identificationNumber} - Después";
    });

    $connection = Mockery::mock(ConnectionInterface::class);
    $connection->shouldReceive('transaction')->andReturnUsing(function (Closure $callback) use (&$transactions) {
        $transactions++;

        return $callback();
    });
    $connections = Mockery::mock(ConnectionResolverInterface::class);
    $connections->shouldReceive('connection')->with('tenant')->andReturn($connection);

    return new UpdateThirdPartiesFromCatalogHandler(new ValidateThirdPartiesUpdateFromCatalogService($single, $snapshots), $apply, $connections);
}

/** @param  list<string>  $numbers */
function updateBatchOf(array $numbers): array
{
    return array_map(static fn (string $n): array => ['ref' => "r{$n}", 'identification_number' => $n], $numbers);
}

it('guarda solo los terceros que cambian, con el actor indicado, en una transacción', function () {
    $handler = makeUpdateHandler(changed: ['2', '3'], applied: $applied, transactions: $transactions);

    $result = $handler->handle(new UpdateThirdPartiesFromCatalogCommand(updateBatchOf(['1', '2', '3']), 'ACTOR'));

    expect($result->hasInvalid())->toBeFalse()
        ->and(array_column($result->toArray(), 'status'))->toBe(['unchanged', 'updated', 'updated'])
        ->and(array_column($result->toArray(), 'search_name'))->toBe(['1 - Antes', '2 - Después', '3 - Después'])
        ->and($applied)->toBe([['2', 'ACTOR'], ['3', 'ACTOR']])
        ->and($transactions)->toBe(1);
});

it('si uno es inválido no guarda ninguno', function () {
    $handler = makeUpdateHandler(changed: ['1', '3'], invalid: ['2' => ['Ciudad no encontrada: 9']], applied: $applied, transactions: $transactions);

    $result = $handler->handle(new UpdateThirdPartiesFromCatalogCommand(updateBatchOf(['1', '2', '3']), 'ACTOR'));

    expect($result->hasInvalid())->toBeTrue()
        ->and(array_column($result->toArray(), 'status'))->toBe(['changed', 'invalid', 'changed'])
        ->and($result->errors())->toBe(['[r2] Ciudad no encontrada: 9'])
        ->and($applied)->toBe([])
        ->and($transactions)->toBe(0);
});

it('no abre transacción si nada cambia', function () {
    $handler = makeUpdateHandler(applied: $applied, transactions: $transactions);

    $result = $handler->handle(new UpdateThirdPartiesFromCatalogCommand(updateBatchOf(['1', '2']), 'ACTOR'));

    expect(array_column($result->toArray(), 'status'))->toBe(['unchanged', 'unchanged'])
        ->and($applied)->toBe([])
        ->and($transactions)->toBe(0);
});

it('deja escapar el error al guardar para que se revierta todo el lote', function () {
    $handler = makeUpdateHandler(changed: ['1'], failOnApply: new RuntimeException('falló la base'));

    $handler->handle(new UpdateThirdPartiesFromCatalogCommand(updateBatchOf(['1']), 'ACTOR'));
})->throws(RuntimeException::class, 'falló la base');

it('cuenta los actualizados y los que no cambiaron', function () {
    $result = makeUpdateHandler(changed: ['2'])->handle(new UpdateThirdPartiesFromCatalogCommand(updateBatchOf(['1', '2']), 'ACTOR'));

    expect($result->count('updated'))->toBe(1)
        ->and($result->count('unchanged'))->toBe(1);
});
