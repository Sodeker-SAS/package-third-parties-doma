<?php

declare(strict_types=1);

use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxProfileVersion;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxResponsibility;
use Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions\InvalidTaxProfileException;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxProfileMissingAttributes;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxProfileVersioning;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxResponsibilityRules;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxProfileAttributes;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxResidencyStatus;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxResponsibilitySource;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxValidity;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TriState;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\VatResponsibility;

function attributes(?int $taxpayer = 2, ?VatResponsibility $vat = VatResponsibility::Responsible, ?string $rutNumber = null): TaxProfileAttributes
{
    return new TaxProfileAttributes($taxpayer, $vat, null, TriState::Undetermined, TaxResidencyStatus::Undetermined, null, TriState::Undetermined, $rutNumber, null, null, null);
}

function responsibility(int $typeId, ?string $from, ?string $to): TaxResponsibility
{
    return new TaxResponsibility(null, uniqid('r', true), 1, $typeId, TaxValidity::fromStrings($from, $to), TaxResponsibilitySource::Rut, null);
}

it('lee lo desconocido como sin determinar, nunca como no', function () {
    expect(TriState::fromNullable(null))->toBe(TriState::Undetermined)
        ->and(TriState::fromNullable(''))->toBe(TriState::Undetermined)
        ->and(TriState::fromNullable('0'))->toBe(TriState::No)
        ->and(VatResponsibility::fromNullable('0'))->toBeNull();
});

it('detecta vigencias que se cruzan', function () {
    $a = TaxValidity::fromStrings('2026-01-01', '2026-03-31');
    expect($a->overlaps(TaxValidity::fromStrings('2026-03-31', null)))->toBeTrue()
        ->and($a->overlaps(TaxValidity::fromStrings('2026-04-01', null)))->toBeFalse()
        ->and(TaxValidity::fromStrings(null, null)->overlaps($a))->toBeTrue();
});

it('rechaza una vigencia que termina antes de empezar', function () {
    TaxValidity::fromStrings('2026-05-01', '2026-04-01');
})->throws(InvalidTaxProfileException::class);

it('abre la primera versión, corrige el mismo día y cierra la anterior con fecha posterior', function () {
    $versioning = new TaxProfileVersioning;
    $today = new DateTimeImmutable('2026-12-01');
    $current = TaxProfileVersion::open('u1', 1, new DateTimeImmutable('2026-01-01'), attributes());

    expect($versioning->decide(null, attributes(), $today, $today))->toBe(TaxProfileVersioning::OPEN_FIRST)
        ->and($versioning->decide($current, attributes(), $today, $today))->toBe(TaxProfileVersioning::NONE)
        ->and($versioning->decide($current, attributes(vat: VatResponsibility::NotResponsible), new DateTimeImmutable('2026-01-01'), $today))->toBe(TaxProfileVersioning::CORRECT_CURRENT)
        ->and($versioning->decide($current, attributes(rutNumber: '123'), new DateTimeImmutable('2026-06-01'), $today))->toBe(TaxProfileVersioning::CORRECT_CURRENT)
        ->and($versioning->decide($current, attributes(vat: VatResponsibility::NotResponsible), new DateTimeImmutable('2026-06-01'), $today))->toBe(TaxProfileVersioning::CLOSE_AND_OPEN);

    $current->closeBefore(new DateTimeImmutable('2026-06-01'));
    expect($current->validTo()?->format('Y-m-d'))->toBe('2026-05-31');
});

it('no acepta «Vigente desde» anterior a la versión vigente ni futura', function (string $date) {
    $current = TaxProfileVersion::open('u1', 1, new DateTimeImmutable('2026-03-01'), attributes());
    (new TaxProfileVersioning)->decide($current, attributes(vat: VatResponsibility::NotResponsible), new DateTimeImmutable($date), new DateTimeImmutable('2026-12-01'));
})->with(['2026-02-01', '2027-01-01'])->throws(InvalidTaxProfileException::class);

it('valida compatibilidades desde datos y el mismo código sin cruces', function () {
    $rules = new TaxResponsibilityRules;
    $rules->assertValid([responsibility(5, '2026-01-01', '2026-05-31'), responsibility(6, '2026-06-01', null)], [[5, 6]]);

    expect(fn () => $rules->assertValid([responsibility(5, '2026-01-01', null), responsibility(6, '2026-06-01', null)], [[5, 6]]))
        ->toThrow(InvalidTaxProfileException::class)
        ->and(fn () => $rules->assertValid([responsibility(5, '2026-01-01', null), responsibility(5, '2026-06-01', null)], []))
        ->toThrow(InvalidTaxProfileException::class);
});

it('lista los atributos decisivos sin determinar', function () {
    $missing = (new TaxProfileMissingAttributes)->for(attributes(taxpayer: null, vat: null), 0);

    expect($missing)->toBe(['taxpayerType', 'vatResponsibility', 'incomeTaxFiler', 'taxResidencyStatus', 'responsibilities'])
        ->and((new TaxProfileMissingAttributes)->for(null, 0))->toBe(['profile']);
});
