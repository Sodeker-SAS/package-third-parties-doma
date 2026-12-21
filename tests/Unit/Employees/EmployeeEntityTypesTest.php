<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Sodeker\ThirdParties\Employees\Application\Handlers\SaveEmployeeExtensionHandler;
use Sodeker\ThirdParties\Employees\Contracts\SyncEmployeeUserContract;
use Sodeker\ThirdParties\Employees\Domain\Exceptions\InvalidEmployeeExtensionException;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Contracts\FilterThirdPartiesByTypeContract;

/*
| Cada entidad del colaborador (banco, EPS, ARL, AFP, CCF y cesantías) debe ser un
| tercero de su tipo base. El formulario solo las lista así; el servidor lo valida.
*/

/** Terceros de prueba: id => códigos de tipo. */
function entityTypesHandler(array $typesById, ?EmployeeExtensionRepositoryInterface $employees = null): SaveEmployeeExtensionHandler
{
    $filter = new class($typesById) implements FilterThirdPartiesByTypeContract
    {
        public function __construct(private array $typesById) {}

        public function idsWithTypes(array $thirdPartyIds, array $typeCodes): array
        {
            return array_values(array_filter($thirdPartyIds, fn (int $id): bool => array_intersect($this->typesById[$id] ?? [], $typeCodes) !== []));
        }
    };

    return new SaveEmployeeExtensionHandler(
        $employees ?? Mockery::mock(EmployeeExtensionRepositoryInterface::class),
        Mockery::mock(SyncEmployeeUserContract::class),
        $filter,
        'tenant',
    );
}

it('rechaza las entidades cuyo tercero no es de su tipo, con el error en cada campo', function (): void {
    $handler = entityTypesHandler([10 => ['BANCO'], 20 => ['CLIENTE'], 30 => ['EPS']]);

    try {
        $handler->handle(1, ['bankId' => 10, 'epsId' => 20, 'arlId' => 30, 'birthDate' => '1990-01-01'], [], 'ACTOR', null);
        $this->fail('Debió rechazar las entidades.');
    } catch (InvalidEmployeeExtensionException $e) {
        expect($e->fieldMessages())->toBe([
            'epsId' => 'Debe ser un tercero de tipo EPS.',
            'arlId' => 'Debe ser un tercero de tipo ARL.',
        ]);
    }
});

it('deja pasar las entidades de su tipo y las que no se eligieron', function (): void {
    $employees = Mockery::mock(EmployeeExtensionRepositoryInterface::class);
    $employees->shouldReceive('findByThirdPartyId')->once()->with(1)->andThrow(new RuntimeException('validó y siguió'));

    expect(fn () => entityTypesHandler([10 => ['BANCO'], 30 => ['EPS']], $employees)
        ->handle(1, ['bankId' => 10, 'epsId' => 30, 'arlId' => null], [], 'ACTOR', null))
        ->toThrow(RuntimeException::class, 'validó y siguió');
});

it('responde 422 con el mensaje de cada campo en cualquier app', function (): void {
    Route::post('/test/employee', fn () => throw InvalidEmployeeExtensionException::wrongEntityType(['epsId' => 'Debe ser un tercero de tipo EPS.']));
    Route::post('/test/employee-missing', fn () => throw InvalidEmployeeExtensionException::missing(['birthDate']));

    $this->postJson('/test/employee')->assertStatus(422)
        ->assertJsonPath('error_code', 'EMPLOYEE_EXTENSION_INVALID')
        ->assertJsonPath('errors', ['extensions.employees.epsId' => ['Debe ser un tercero de tipo EPS.']]);
    $this->postJson('/test/employee-missing')->assertStatus(422)
        ->assertJsonPath('errors', ['extensions.employees.birthDate' => ['Campo obligatorio.']]);
});
