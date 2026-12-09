<?php

declare(strict_types=1);

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ApplyThirdPartyUpdateService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyEmailsLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyTypesLinksService;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyNotFoundException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyUpdateValidation;

function storedThirdParty(): ThirdParty
{
    return new ThirdParty(
        id: 10,
        uuid: 'UUID-10',
        identificationTypeId: 3,
        countryId: 2,
        regionId: null,
        cityId: null,
        issuanceCityId: 16,
        taxRegimeTypeId: [4],
        taxpayerTypeId: 3,
        vatResponsibility: '1',
        legislationTypeId: null,
        identificationNumber: '1020304050',
        dv: null,
        firstName: 'Federico',
        otherName: null,
        firstLastName: 'Gutierrez',
        secondLastName: null,
        fullName: 'Federico Gutierrez',
        companyName: null,
        searchName: '1020304050 - Federico Gutierrez',
        address: 'Calle 10',
        phoneCode: '+57',
        phoneNumber: '3001234567',
        contactPhoneCode: null,
        contactPhoneNumber: null,
        status: ThirdPartyStatus::from('1'),
        createdBy: 'CREATOR',
        updatedBy: 'CREATOR',
        createdAt: new DateTimeImmutable,
        updatedAt: new DateTimeImmutable,
    );
}

function storedSnapshot(): ThirdPartyCatalogSnapshot
{
    return new ThirdPartyCatalogSnapshot(10, 'UUID-10', '1020304050', true, [], [
        'emails' => [['emailId' => 77, 'emailTypeId' => 9, 'emailValue' => 'pagos@federico.co']],
    ]);
}

/**
 * @param  array<string, array{old: mixed, new: mixed}>  $changes
 * @param  list<array<string, mixed>>|null  $typeCalls
 * @param  list<array<string, mixed>>|null  $emailCalls
 * @param  list<array{0: int, 1: ThirdPartyTaxProfileInputDTO, 2: string}>|null  $taxCalls
 */
function applyUpdate(array $changes, ?ThirdParty &$saved = null, ?array &$typeCalls = null, ?array &$emailCalls = null, ?array &$taxCalls = null): string
{
    $saved = null;
    $typeCalls = [];
    $emailCalls = [];
    $taxCalls = [];

    $repository = Mockery::mock(ThirdPartyRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')->with('UUID-10')->andReturn(storedThirdParty());
    $repository->shouldReceive('update')->andReturnUsing(function (ThirdParty $thirdParty) use (&$saved): void {
        $saved = $thirdParty;
    });

    $types = Mockery::mock(SaveThirdPartyTypesLinksService::class);
    $types->shouldReceive('execute')->andReturnUsing(function (int $id, array $typeIds, ?string $actor) use (&$typeCalls): bool {
        $typeCalls[] = [$id, $typeIds, $actor];

        return true;
    });

    $emails = Mockery::mock(SaveThirdPartyEmailsLinksService::class);
    $emails->shouldNotReceive('execute');
    $emails->shouldReceive('add')->andReturnUsing(function (int $id, array $rows, ?string $actor) use (&$emailCalls): void {
        $emailCalls[] = [$id, $rows, $actor];
    });

    $taxProfiles = Mockery::mock(SaveThirdPartyTaxProfileContract::class);
    $taxProfiles->shouldReceive('save')->andReturnUsing(function (int $id, ThirdPartyTaxProfileInputDTO $input, string $actor) use (&$taxCalls): void {
        $taxCalls[] = [$id, $input, $actor];
    });

    return (new ApplyThirdPartyUpdateService($repository, $types, $emails, $taxProfiles))
        ->execute(storedSnapshot(), new ThirdPartyUpdateValidation(changes: $changes), 'ACTOR');
}

it('guarda los campos que cambian y conserva el resto', function () {
    applyUpdate([
        'address' => ['old' => 'Calle 10', 'new' => 'Carrera 7'],
        'city_id' => ['old' => null, 'new' => 15],
        'region_id' => ['old' => null, 'new' => 7],
        'country_id' => ['old' => 2, 'new' => 1],
        'vat_responsibility' => ['old' => '1', 'new' => '0'],
        'tax_regime_type_id' => ['old' => [4], 'new' => [6]],
    ], $saved);

    expect($saved->address())->toBe('Carrera 7')
        ->and($saved->cityId())->toBe(15)
        ->and($saved->regionId())->toBe(7)
        ->and($saved->countryId())->toBe(1)
        ->and($saved->vatResponsibility())->toBe('0')
        ->and($saved->taxRegimeTypeId())->toBe([6])
        ->and($saved->phoneNumber())->toBe('3001234567')
        ->and($saved->issuanceCityId())->toBe(16)
        ->and($saved->updatedBy())->toBe('ACTOR');
});

it('nunca toca identificación, DV, estado ni tipo de contribuyente', function () {
    applyUpdate(['address' => ['old' => 'Calle 10', 'new' => 'Carrera 7']], $saved);

    expect($saved->identificationTypeId())->toBe(3)
        ->and($saved->identificationNumber())->toBe('1020304050')
        ->and($saved->dv())->toBeNull()
        ->and($saved->status())->toBe(ThirdPartyStatus::from('1'))
        ->and($saved->taxpayerTypeId())->toBe(3);
});

it('recalcula nombre completo y de búsqueda cuando cambian los nombres', function () {
    $searchName = applyUpdate([
        'other_names' => ['old' => null, 'new' => 'Andrés'],
        'second_last_name' => ['old' => null, 'new' => 'Ramírez'],
    ], $saved);

    expect($saved->fullName())->toBe('Federico Andrés Gutierrez Ramírez')
        ->and($saved->searchName())->toBe('1020304050 - Federico Andrés Gutierrez Ramírez')
        ->and($searchName)->toBe('1020304050 - Federico Andrés Gutierrez Ramírez');
});

it('conserva nombre completo y de búsqueda si los nombres no cambian', function () {
    $searchName = applyUpdate(['address' => ['old' => 'Calle 10', 'new' => 'Carrera 7']], $saved);

    expect($saved->fullName())->toBe('Federico Gutierrez')
        ->and($searchName)->toBe('1020304050 - Federico Gutierrez');
});

it('deja en el historial los campos que cambiaron con su autor', function () {
    applyUpdate([
        'address' => ['old' => 'Calle 10', 'new' => 'Carrera 7'],
        'first_name' => ['old' => 'Federico', 'new' => 'Fede'],
        'third_party_types' => ['old' => [3], 'new' => [3, 5]],
    ], $saved);

    expect($saved->changeHistory())->toMatchArray(['type' => 'update', 'performed_by' => 'ACTOR'])
        ->and($saved->changeHistory()['changes'])->toBe([
            'firstName' => ['old' => 'Federico', 'new' => 'Fede'],
            'fullName' => ['old' => 'Federico Gutierrez', 'new' => 'Fede Gutierrez'],
            'searchName' => ['old' => '1020304050 - Federico Gutierrez', 'new' => '1020304050 - Fede Gutierrez'],
            'address' => ['old' => 'Calle 10', 'new' => 'Carrera 7'],
            'thirdPartyTypesId' => ['old' => [3], 'new' => [3, 5]],
        ]);
});

it('agrega solo los tipos de tercero nuevos', function () {
    applyUpdate(['third_party_types' => ['old' => [3], 'new' => [3, 5]]], typeCalls: $typeCalls, emailCalls: $emailCalls);

    expect($typeCalls)->toBe([[10, [5], 'ACTOR']])
        ->and($emailCalls)->toBe([]);
});

it('agrega solo los correos nuevos, sin quitar los que ya tiene', function () {
    applyUpdate(['emails' => [
        'old' => [['emailTypeId' => 9, 'emailValue' => 'pagos@federico.co']],
        'new' => [
            ['emailTypeId' => 9, 'emailValue' => 'pagos@federico.co'],
            ['emailTypeId' => 10, 'emailValue' => 'facturas@federico.co'],
        ],
    ]], $saved, $typeCalls, $emailCalls);

    expect($emailCalls)->toBe([[10, [['emailTypeId' => 10, 'emailValue' => 'facturas@federico.co']], 'ACTOR']])
        ->and($typeCalls)->toBe([])
        ->and($saved->changeHistory()['changes'])->toHaveKey('emails');
});

it('guarda lo tributario que cambia en el perfil tributario, con el tipo de persona que ya tenía', function () {
    applyUpdate([
        'vat_responsibility' => ['old' => '1', 'new' => '2'],
        'tax_regime_type_id' => ['old' => [4], 'new' => [6]],
    ], taxCalls: $taxCalls);

    expect($taxCalls)->toHaveCount(1);

    [$id, $input, $actor] = $taxCalls[0];

    expect($id)->toBe(10)
        ->and($actor)->toBe('ACTOR')
        ->and($input->taxpayerTypeId)->toBe(3)
        ->and($input->vatResponsibility)->toBe('2')
        ->and($input->legislationTypeId)->toBeNull()
        ->and($input->responsibilityIds)->toBe([6])
        ->and($input->includesAdvanced)->toBeFalse();
});

it('no abre una versión del perfil tributario si lo tributario no cambia', function () {
    applyUpdate(['address' => ['old' => 'Calle 10', 'new' => 'Carrera 7']], taxCalls: $taxCalls);

    expect($taxCalls)->toBe([]);
});

it('falla si el tercero ya no existe', function () {
    $repository = Mockery::mock(ThirdPartyRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')->andReturnNull();

    (new ApplyThirdPartyUpdateService($repository, Mockery::mock(SaveThirdPartyTypesLinksService::class), Mockery::mock(SaveThirdPartyEmailsLinksService::class), Mockery::mock(SaveThirdPartyTaxProfileContract::class)))
        ->execute(storedSnapshot(), new ThirdPartyUpdateValidation(changes: ['address' => ['old' => 'a', 'new' => 'b']]), 'ACTOR');
})->throws(ThirdPartyNotFoundException::class);
