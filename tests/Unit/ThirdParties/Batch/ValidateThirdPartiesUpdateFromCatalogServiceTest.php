<?php

declare(strict_types=1);

use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesUpdateFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyUpdateFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyCatalogSnapshotRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyUpdateValidation;

/**
 * Lote de actualización con el validador individual y el repositorio simulados.
 *
 * @param  array<string, bool>  $stored  número => activo, de los terceros que existen
 * @param  array<string, ThirdPartyUpdateValidation>  $validations  número => resultado de validarlo
 * @param  list<list<string>>|null  $queried  números pedidos al repositorio, por consulta
 */
function makeBatchUpdateValidator(array $stored = [], array $validations = [], ?array &$queried = null): ValidateThirdPartiesUpdateFromCatalogService
{
    $queried = [];
    $snapshots = Mockery::mock(ThirdPartyCatalogSnapshotRepositoryInterface::class);
    $snapshots->shouldReceive('findByIdentificationNumbers')->andReturnUsing(function (array $numbers) use ($stored, &$queried) {
        $queried[] = $numbers;
        $found = [];
        foreach ($numbers as $number) {
            if (isset($stored[$number])) {
                $found[$number] = new ThirdPartyCatalogSnapshot(1, 'U', $number, $stored[$number], [], ['search_name' => "{$number} - Tercero"]);
            }
        }

        return $found;
    });

    $single = Mockery::mock(ValidateThirdPartyUpdateFromCatalogService::class);
    $single->shouldReceive('execute')->andReturnUsing(
        fn (ThirdPartyCatalogSnapshot $current, array $input) => $validations[$current->identificationNumber] ?? new ThirdPartyUpdateValidation,
    );

    return new ValidateThirdPartiesUpdateFromCatalogService($single, $snapshots);
}

function addressChange(): ThirdPartyUpdateValidation
{
    return new ThirdPartyUpdateValidation(
        changes: [
            'address' => ['old' => 'Calle 1', 'new' => 'Calle 2'],
            'city_id' => ['old' => 15, 'new' => 16],
        ],
        desired: ['address' => 'Calle 2', 'city_id' => 16],
    );
}

it('devuelve unchanged, changed o invalid por ref, con los campos que cambian', function () {
    $service = makeBatchUpdateValidator(
        stored: ['111' => true, '222' => true, '333' => true],
        validations: [
            '222' => addressChange(),
            '333' => new ThirdPartyUpdateValidation(errors: ['Ciudad no encontrada: 9']),
        ],
    );

    $result = $service->execute([
        ['ref' => 'a', 'identification_number' => '111'],
        ['ref' => 'b', 'identification_number' => '222'],
        ['ref' => 'c', 'identification_number' => '333'],
    ]);

    expect($result['valid'])->toBeFalse()
        ->and($result['results'])->toBe([
            ['ref' => 'a', 'identification_number' => '111', 'status' => 'unchanged', 'valid' => true, 'errors' => [], 'search_name' => '111 - Tercero', 'changes' => []],
            ['ref' => 'b', 'identification_number' => '222', 'status' => 'changed', 'valid' => true, 'errors' => [], 'search_name' => '222 - Tercero', 'changes' => ['address', 'city']],
            ['ref' => 'c', 'identification_number' => '333', 'status' => 'invalid', 'valid' => false, 'errors' => ['Ciudad no encontrada: 9'], 'search_name' => null],
        ]);
});

it('es válido cuando ningún tercero tiene errores', function () {
    $result = makeBatchUpdateValidator(stored: ['111' => true], validations: ['111' => addressChange()])
        ->execute([['identification_number' => '111']]);

    expect($result['valid'])->toBeTrue();
});

it('rechaza el tercero que no existe', function () {
    $result = makeBatchUpdateValidator()->execute([['ref' => 'a', 'identification_number' => '999']]);

    expect($result['results'][0]['status'])->toBe('invalid')
        ->and($result['results'][0]['errors'])->toBe(['No existe un tercero con identificación: 999']);
});

it('rechaza el tercero inactivo', function () {
    $result = makeBatchUpdateValidator(stored: ['111' => false])->execute([['ref' => 'a', 'identification_number' => '111']]);

    expect($result['results'][0]['errors'])->toBe(['Tercero inactivo: 111, no se puede actualizar.']);
});

it('rechaza el tercero sin número de identificación', function () {
    $result = makeBatchUpdateValidator()->execute([['ref' => 'a', 'first_name' => 'Juan']]);

    expect($result['results'][0]['errors'])->toBe(['El número de identificación es obligatorio para actualizar un tercero.']);
});

it('rechaza el número repetido dentro del lote', function () {
    $result = makeBatchUpdateValidator(stored: ['111' => true])->execute([
        ['ref' => 'a', 'identification_number' => '111'],
        ['ref' => 'b', 'identification_number' => '111'],
    ]);

    expect(array_column($result['results'], 'status'))->toBe(['unchanged', 'invalid'])
        ->and($result['results'][1]['errors'])->toBe(['El número de identificación 111 está repetido en el lote (ref a).']);
});

it('reporta los elementos que no son objeto', function () {
    $result = makeBatchUpdateValidator()->execute(['texto']);

    expect($result['results'][0])->toMatchArray(['ref' => '0', 'status' => 'invalid', 'errors' => ['Cada tercero debe ser un objeto.']]);
});

it('busca los terceros del lote en una sola consulta, con el número normalizado', function () {
    makeBatchUpdateValidator(queried: $queried)->execute([
        ['identification_number' => ' 111 '],
        ['identification_number' => '2 2 2'],
        ['identification_number' => '111'],
    ]);

    expect($queried)->toBe([['111', '222']]);
});

it('valida cada tercero sin su ref', function () {
    $received = [];
    $snapshots = Mockery::mock(ThirdPartyCatalogSnapshotRepositoryInterface::class);
    $snapshots->shouldReceive('findByIdentificationNumbers')
        ->andReturn(['111' => new ThirdPartyCatalogSnapshot(1, 'U', '111', true, [], [])]);
    $single = Mockery::mock(ValidateThirdPartyUpdateFromCatalogService::class);
    $single->shouldReceive('execute')->andReturnUsing(function (ThirdPartyCatalogSnapshot $current, array $input) use (&$received) {
        $received[] = $input;

        return new ThirdPartyUpdateValidation;
    });

    (new ValidateThirdPartiesUpdateFromCatalogService($single, $snapshots))
        ->execute([['ref' => 'a', 'identification_number' => '111', 'address' => 'Calle 2']]);

    expect($received)->toBe([['identification_number' => '111', 'address' => 'Calle 2']]);
});
