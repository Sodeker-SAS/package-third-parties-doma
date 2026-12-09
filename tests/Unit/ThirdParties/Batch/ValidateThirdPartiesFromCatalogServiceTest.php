<?php

declare(strict_types=1);

use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\PrepareThirdPartyFromCatalogResult;

/**
 * Lote con el validador individual simulado.
 *
 * @param  array<string, list<string>>  $errorsByNumber  número => errores de la validación completa
 * @param  array<string, string>  $existingByNumber  número => search_name del tercero que ya existe
 */
function makeBatchValidator(array $errorsByNumber = [], ?array &$received = null, array $existingByNumber = [], ?array &$primed = null): ValidateThirdPartiesFromCatalogService
{
    $received = [];
    $primed = [];
    $single = Mockery::mock(ValidateThirdPartyFromCatalogService::class);
    $single->shouldReceive('primeExisting')->andReturnUsing(function (iterable $thirdParties) use (&$primed): void {
        $primed[] = $thirdParties;
    });
    $single->shouldReceive('execute')->andReturnUsing(function (array $thirdParty) use ($errorsByNumber, $existingByNumber, &$received) {
        $received[] = $thirdParty;
        $number = (string) ($thirdParty['identification_number'] ?? '');

        if (isset($existingByNumber[$number])) {
            return new PrepareThirdPartyFromCatalogResult(false, ['ya existe'], null, $number, true, $existingByNumber[$number]);
        }

        $errors = $errorsByNumber[$number] ?? [];

        return new PrepareThirdPartyFromCatalogResult(
            $errors === [],
            $errors,
            $errors === [] ? ['search_name' => "{$number} - Tercero"] : null,
            $number === '' ? null : $number,
        );
    });

    return new ValidateThirdPartiesFromCatalogService($single);
}

it('devuelve el resultado de cada tercero con su ref y todos sus errores', function () {
    $service = makeBatchValidator(['111' => ['Falta la dirección.', 'Ciudad no encontrada: 9']]);

    $result = $service->execute([
        ['ref' => 'detalle-1', 'identification_number' => '111'],
        ['ref' => 'detalle-2', 'identification_number' => '222'],
    ]);

    expect($result['valid'])->toBeFalse()
        ->and($result['results'])->toBe([
            ['ref' => 'detalle-1', 'identification_number' => '111', 'status' => 'invalid', 'valid' => false, 'errors' => ['Falta la dirección.', 'Ciudad no encontrada: 9'], 'search_name' => null],
            ['ref' => 'detalle-2', 'identification_number' => '222', 'status' => 'valid', 'valid' => true, 'errors' => [], 'search_name' => '222 - Tercero'],
        ]);
});

it('es válido cuando todos los terceros lo son', function () {
    expect(makeBatchValidator()->execute([['identification_number' => '111']])['valid'])->toBeTrue();
});

it('trata como existing, sin errores, al tercero que ya existe', function () {
    $result = makeBatchValidator([], $received, ['900' => '900 - ACME SAS'])->execute([
        ['ref' => 'a', 'identification_number' => '900'],
    ]);

    expect($result['valid'])->toBeTrue()
        ->and($result['results'][0])->toMatchArray(['status' => 'existing', 'valid' => true, 'errors' => [], 'search_name' => '900 - ACME SAS']);
});

it('precarga los existentes del lote una sola vez y sin el ref', function () {
    makeBatchValidator([], $received, [], $primed)->execute([
        ['ref' => 'a', 'identification_number' => '111'],
        ['ref' => 'b', 'identification_number' => '222'],
    ]);

    expect($primed)->toBe([[['identification_number' => '111'], ['identification_number' => '222']]]);
});

it('usa la posición como ref cuando no se envía', function () {
    $result = makeBatchValidator()->execute([
        ['identification_number' => '111'],
        ['ref' => '  ', 'identification_number' => '222'],
    ]);

    expect(array_column($result['results'], 'ref'))->toBe(['0', '1']);
});

it('no le pasa el ref a la validación del tercero', function () {
    makeBatchValidator([], $received)->execute([['ref' => 'x', 'identification_number' => '111']]);

    expect($received)->toBe([['identification_number' => '111']]);
});

it('marca los números de identificación repetidos dentro del lote', function () {
    $result = makeBatchValidator()->execute([
        ['ref' => 'a', 'identification_number' => '1020304'],
        ['ref' => 'b', 'identification_number' => '1020304'],
    ]);

    expect($result['valid'])->toBeFalse()
        ->and($result['results'][0]['status'])->toBe('valid')
        ->and($result['results'][1]['status'])->toBe('invalid')
        ->and($result['results'][1]['errors'])->toBe(['El número de identificación 1020304 está repetido en el lote (ref a).']);
});

it('reporta los elementos que no son objeto sin validarlos', function () {
    $result = makeBatchValidator([], $received)->execute(['no-es-objeto']);

    expect($received)->toBe([])
        ->and($result['results'][0])->toMatchArray([
            'ref' => '0',
            'identification_number' => null,
            'status' => 'invalid',
            'errors' => ['Cada tercero debe ser un objeto.'],
        ]);
});
