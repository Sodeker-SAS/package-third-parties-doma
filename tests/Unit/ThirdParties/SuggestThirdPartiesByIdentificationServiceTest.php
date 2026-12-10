<?php

declare(strict_types=1);

use Sodeker\ThirdParties\Employees\Application\Services\SuggestEmployeeThirdPartiesService;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\Support\Search\SearchRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SuggestThirdPartiesByIdentificationService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;

/** Buscador que devuelve filas fijas y guarda cómo se le llamó. */
function suggestionsSearch(array $rows): SearchRepositoryInterface
{
    return new class($rows) implements SearchRepositoryInterface
    {
        public array $calls = [];

        public function __construct(private array $rows) {}

        public function search(string $query, array $fields, int $limit, array $filters = [], array $selectFields = []): array
        {
            $this->calls[] = compact('query', 'fields', 'limit', 'selectFields');

            return ['data' => $this->rows, 'total' => count($this->rows)];
        }
    };
}

function suggestionsService(SearchRepositoryInterface $search, array $types = []): SuggestThirdPartiesByIdentificationService
{
    $links = Mockery::mock(ThirdPartyTypesLinksRepositoryInterface::class);
    $links->shouldReceive('typeDescriptionsByThirdParty')->andReturn($types);

    return new SuggestThirdPartiesByIdentificationService($search, $links);
}

it('no consulta con menos caracteres de los necesarios', function (): void {
    $search = suggestionsSearch([['id' => 1, 'uuid' => 'U1']]);

    expect(suggestionsService($search)->execute(' 10 '))->toBe([])
        ->and($search->calls)->toBe([]);
});

it('sugiere los terceros por número de identificación con sus tipos', function (): void {
    $search = suggestionsSearch([
        ['id' => 1, 'uuid' => 'U1', 'full_name' => 'Ana Ruiz', 'search_name' => '1020304050 - Ana Ruiz', 'identification_number' => '1020304050', 'status' => '1'],
        ['id' => 2, 'uuid' => 'U2', 'full_name' => 'Empresa', 'search_name' => '1020999 - Empresa', 'identification_number' => '1020999', 'status' => '0'],
    ]);

    $result = suggestionsService($search, [1 => ['Cliente', 'Proveedor']])->execute('1020');

    expect($search->calls[0]['query'])->toBe('1020')
        ->and($search->calls[0]['fields'])->toBe(['identification_number'])
        ->and($result)->toBe([
            ['id' => 1, 'uuid' => 'U1', 'fullName' => 'Ana Ruiz', 'searchName' => '1020304050 - Ana Ruiz', 'identificationNumber' => '1020304050', 'status' => '1', 'types' => ['Cliente', 'Proveedor']],
            ['id' => 2, 'uuid' => 'U2', 'fullName' => 'Empresa', 'searchName' => '1020999 - Empresa', 'identificationNumber' => '1020999', 'status' => '0', 'types' => []],
        ]);
});

it('marca en Colaboradores los terceros que ya son colaboradores', function (): void {
    $search = suggestionsSearch([
        ['id' => 1, 'uuid' => 'U1', 'search_name' => 'Ana', 'identification_number' => '1020', 'status' => '1'],
        ['id' => 2, 'uuid' => 'U2', 'search_name' => 'Luis', 'identification_number' => '10201', 'status' => '1'],
    ]);
    $employees = Mockery::mock(EmployeeExtensionRepositoryInterface::class);
    $employees->shouldReceive('thirdPartyIdsWithEmployee')->with([1, 2])->andReturn([2]);

    $result = (new SuggestEmployeeThirdPartiesService(suggestionsService($search), $employees))->execute('1020');

    expect(array_column($result, 'inModule', 'uuid'))->toBe(['U1' => false, 'U2' => true]);
});
