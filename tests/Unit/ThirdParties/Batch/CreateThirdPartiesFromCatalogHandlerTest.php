<?php

declare(strict_types=1);

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\QueryException;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartiesFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartiesFromCatalogHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\StoreThirdPartyFromPreparedService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\PrepareThirdPartyFromCatalogResult;

/**
 * Handler con dobles: validación simulada por número, creación que anota lo que
 * crea y una conexión cuyas transacciones solo ejecutan el callback (y se cuentan).
 *
 * @param  array<string, list<string>>  $invalid  número => errores
 * @param  array<string, string>  $existing  número => search_name de un tercero que ya existe
 * @param  array<string, Throwable>  $failOnCreate  número => excepción al insertarlo
 * @param  array<string, array{status: string, search_name: string}>  $foundAfterFailure  lo que encuentra el repositorio
 */
function makeBatchHandler(
    array $invalid = [],
    array $existing = [],
    array $failOnCreate = [],
    array $foundAfterFailure = [],
    int $chunkSize = 100,
    ?array &$created = null,
    ?int &$transactions = null,
): CreateThirdPartiesFromCatalogHandler {
    $created = [];
    $transactions = 0;

    $single = Mockery::mock(ValidateThirdPartyFromCatalogService::class);
    $single->shouldReceive('primeExisting');
    $single->shouldReceive('execute')->andReturnUsing(function (array $thirdParty) use ($invalid, $existing) {
        $number = (string) $thirdParty['identification_number'];
        if (isset($existing[$number])) {
            return new PrepareThirdPartyFromCatalogResult(false, ['ya existe'], null, $number, true, $existing[$number]);
        }
        if (isset($invalid[$number])) {
            return new PrepareThirdPartyFromCatalogResult(false, $invalid[$number], null, $number);
        }

        return new PrepareThirdPartyFromCatalogResult(true, [], ['identification_number' => $number, 'search_name' => "{$number} - Tercero"], $number);
    });

    $store = Mockery::mock(StoreThirdPartyFromPreparedService::class);
    $store->shouldReceive('execute')->andReturnUsing(function (array $data, string $actor, CreationSource $source) use ($failOnCreate, &$created) {
        $number = $data['identification_number'];
        if (isset($failOnCreate[$number])) {
            throw $failOnCreate[$number];
        }
        $created[] = [$number, $actor, $source];

        return ['id' => 1000 + count($created), 'search_name' => $data['search_name']];
    });

    $repository = Mockery::mock(ThirdPartyRepositoryInterface::class);
    $repository->shouldReceive('findStatusesByIdentificationNumbers')->andReturn($foundAfterFailure);

    $connection = Mockery::mock(ConnectionInterface::class);
    $connection->shouldReceive('transaction')->andReturnUsing(function (Closure $callback) use (&$transactions) {
        $transactions++;

        return $callback();
    });
    $connections = Mockery::mock(ConnectionResolverInterface::class);
    $connections->shouldReceive('connection')->with('tenant')->andReturn($connection);

    return new CreateThirdPartiesFromCatalogHandler(new ValidateThirdPartiesFromCatalogService($single), $store, $repository, $connections, $chunkSize);
}

/** @param  list<string>  $numbers */
function batchOf(array $numbers): array
{
    return array_map(static fn (string $n): array => ['ref' => "r{$n}", 'identification_number' => $n], $numbers);
}

function uniqueViolation(): QueryException
{
    return new QueryException('tenant', 'insert into "shd_third_parties"', [], new PDOException('duplicate key value violates unique constraint', 23505));
}

it('atómico: crea todo el lote con el actor y el origen indicados', function () {
    $handler = makeBatchHandler(created: $created);

    $result = $handler->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2', '3']), 'ACTOR', CreationSource::Api));

    expect($result->hasInvalid())->toBeFalse()
        ->and(array_column($result->toArray(), 'status'))->toBe(['created', 'created', 'created'])
        ->and(array_column($result->toArray(), 'search_name'))->toBe(['1 - Tercero', '2 - Tercero', '3 - Tercero'])
        ->and($created)->toBe([['1', 'ACTOR', CreationSource::Api], ['2', 'ACTOR', CreationSource::Api], ['3', 'ACTOR', CreationSource::Api]]);
});

it('atómico: si uno es inválido no crea ninguno', function () {
    $handler = makeBatchHandler(invalid: ['2' => ['El campo dirección es obligatorio.']], created: $created, transactions: $transactions);

    $result = $handler->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2', '3']), 'ACTOR', CreationSource::Api));

    expect($result->hasInvalid())->toBeTrue()
        ->and(array_column($result->toArray(), 'status'))->toBe(['valid', 'invalid', 'valid'])
        ->and($result->errors())->toBe(['[r2] El campo dirección es obligatorio.'])
        ->and($created)->toBe([])
        ->and($transactions)->toBe(0);
});

it('parcial: crea los válidos y reporta los inválidos (importación)', function () {
    $handler = makeBatchHandler(invalid: ['2' => ['Error']], created: $created);

    $result = $handler->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2', '3']), 'ACTOR', CreationSource::Importado, atomic: false));

    expect(array_column($result->toArray(), 'status'))->toBe(['created', 'invalid', 'created'])
        ->and(array_column($created, 2))->toBe([CreationSource::Importado, CreationSource::Importado]);
});

it('parcial: una transacción por bloque; atómico: una sola', function () {
    makeBatchHandler(chunkSize: 2, transactions: $transactions)
        ->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2', '3', '4', '5']), 'ACTOR', CreationSource::Importado, atomic: false));
    // 3 bloques (2+2+1) + 5 savepoints, uno por tercero.
    expect($transactions)->toBe(3 + 5);

    makeBatchHandler(chunkSize: 2, transactions: $transactions)
        ->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2', '3', '4', '5']), 'ACTOR', CreationSource::Api));
    expect($transactions)->toBe(1 + 5);
});

it('no crea el que ya existe: lo devuelve como existing con su search_name', function () {
    $handler = makeBatchHandler(existing: ['2' => '2 - ACME SAS'], created: $created);

    $result = $handler->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2']), 'ACTOR', CreationSource::Api));

    expect($result->hasInvalid())->toBeFalse()
        ->and($result->toArray()[1])->toMatchArray(['status' => 'existing', 'search_name' => '2 - ACME SAS'])
        ->and(array_column($created, 0))->toBe(['1']);
});

it('si otra petición lo crea entre la validación y la inserción, queda como existing', function () {
    $handler = makeBatchHandler(
        failOnCreate: ['2' => uniqueViolation()],
        foundAfterFailure: ['2' => ['status' => '1', 'search_name' => '2 - Creado por otra petición']],
    );

    $result = $handler->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2', '3']), 'ACTOR', CreationSource::Api));

    expect(array_column($result->toArray(), 'status'))->toBe(['created', 'existing', 'created'])
        ->and($result->toArray()[1]['search_name'])->toBe('2 - Creado por otra petición');
});

it('no oculta otros errores de base de datos', function () {
    $handler = makeBatchHandler(failOnCreate: ['2' => new QueryException('tenant', 'insert', [], new PDOException('connection lost', 8006))]);

    $handler->handle(new CreateThirdPartiesFromCatalogCommand(batchOf(['1', '2']), 'ACTOR', CreationSource::Api));
})->throws(QueryException::class);
