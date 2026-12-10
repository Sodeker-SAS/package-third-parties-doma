<?php

declare(strict_types=1);

use Sodeker\ThirdParties\Support\Search\SearchRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Application\Services\AutocompleteThirdPartiesService;
use Sodeker\ThirdParties\ThirdParties\Domain\Gateways\ModulePermissionGatewayInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyTypesLinksRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartySharedFieldsPolicy;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Gateways\DenyAllModulePermissionGateway;

it('trata como compartido al tercero base o con tipos de otros módulos', function (): void {
    $policy = new ThirdPartySharedFieldsPolicy;

    expect($policy->isShared([], [7]))->toBeTrue()
        ->and($policy->isShared([3, 7], [7]))->toBeTrue()
        ->and($policy->isShared([7], [7]))->toBeFalse()
        ->and($policy->isShared(['7'], [7, 8]))->toBeFalse();
});

it('bloquea solo los grupos que ya tienen dato, y lo sin determinar se completa', function (): void {
    $groups = (new ThirdPartySharedFieldsPolicy)->filledGroups([
        'identificationNumber' => '1020304050',
        'firstName' => 'Ana',
        'otherName' => '',
        'phoneCode' => '+57',
        'phoneNumber' => '',
        'contactPhoneNumber' => '3001234567',
        'status' => '1',
        'emails' => [],
        'taxpayerTypeId' => null,
        'taxRegimeTypeId' => [],
        'taxProfile' => ['incomeTaxFiler' => 'undetermined', 'activities' => [['ciiuCode' => '0010']]],
    ]);

    expect($groups)->toContain('identificationNumber', 'firstName', 'contactPhoneNumber', 'status', 'taxActivities')
        ->not->toContain('otherName', 'phoneNumber', 'emails', 'taxRut', 'taxResponsibilities', 'taxAdvanced');
});

it('conserva lo guardado de los grupos indicados y deja el resto de la entrada', function (): void {
    $input = [
        'firstName' => 'Otro',
        'otherName' => 'María',
        'phoneCode' => '+1',
        'phoneNumber' => '555',
        'taxpayerTypeId' => 2,
        'taxProfile' => ['rutFormNumber' => '999', 'activities' => []],
    ];
    $saved = [
        'firstName' => 'Ana',
        'otherName' => null,
        'phoneCode' => '+57',
        'phoneNumber' => '3001234567',
        'taxpayerTypeId' => 1,
        'taxProfile' => ['rutFormNumber' => '123', 'activities' => [['ciiuCode' => '0010']]],
    ];

    $result = (new ThirdPartySharedFieldsPolicy)->keepCurrent($input, $saved, ['firstName', 'phoneNumber', 'taxRut', 'taxActivities']);

    expect($result['firstName'])->toBe('Ana')
        ->and($result['otherName'])->toBe('María')
        ->and($result['phoneCode'])->toBe('+57')
        ->and($result['phoneNumber'])->toBe('3001234567')
        ->and($result['taxpayerTypeId'])->toBe(1)
        ->and($result['taxProfile']['rutFormNumber'])->toBe('123')
        ->and($result['taxProfile']['activities'])->toBe([['ciiuCode' => '0010']]);
});

it('niega todo si la app no registró su adaptador de permisos', function (): void {
    expect(app(ModulePermissionGatewayInterface::class))->toBeInstanceOf(DenyAllModulePermissionGateway::class)
        ->and(app(ModulePermissionGatewayInterface::class)->can('employees', 'edit'))->toBeFalse();
});

it('filtra el buscador por el código del tipo y quita los filtros de la interfaz', function (): void {
    $search = new class implements SearchRepositoryInterface
    {
        public array $filters = [];

        public function search(string $query, array $fields, int $limit, array $filters = [], array $selectFields = []): array
        {
            $this->filters = $filters;

            return ['data' => []];
        }
    };
    $links = Mockery::mock(ThirdPartyTypesLinksRepositoryInterface::class);
    $links->shouldReceive('thirdPartyIdsWithTypeCode')->once()->with('PROV')->andReturn([4, 9]);

    (new AutocompleteThirdPartiesService($search, $links))->execute('acme', ['search_name'], 10, ['thirdPartyTypeCode' => 'PROV', 'disabled_ids' => [1], 'status' => '1'], []);

    expect($search->filters)->toBe(['status' => '1', 'id' => [4, 9]]);
});
