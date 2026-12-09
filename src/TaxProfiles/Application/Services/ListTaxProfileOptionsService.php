<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\Services;

use Sodeker\ThirdParties\TaxProfiles\Contracts\ListTaxProfileOptionsContract;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxCatalogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\MunicipalIcaRegime;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\RutFormConcept;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxActivityType;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxQualification;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxResidencyStatus;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxResponsibilitySource;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TriState;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\VatResponsibility;

/** Opciones del perfil tributario: salen de los enums del dominio y del catálogo, no del frontend. */
final class ListTaxProfileOptionsService implements ListTaxProfileOptionsContract
{
    public function __construct(private TaxCatalogRepositoryInterface $catalog) {}

    public function execute(): array
    {
        $options = static fn (array $cases): array => array_map(static fn ($case): array => ['id' => $case->value, 'description' => $case->label()], $cases);

        return [
            'triState' => $options(TriState::cases()),
            'taxResidencyStatuses' => $options(TaxResidencyStatus::cases()),
            'vatResponsibilities' => $options(VatResponsibility::cases()),
            'rutFormConcepts' => $options(RutFormConcept::cases()),
            'activityTypes' => $options(TaxActivityType::cases()),
            'responsibilitySources' => $options(TaxResponsibilitySource::cases()),
            'municipalIcaRegimes' => $options(MunicipalIcaRegime::cases()),
            'qualifications' => array_map(static fn (TaxQualification $case): array => [
                'id' => $case->value,
                'description' => $case->label(),
                'category' => $case->category(),
            ], TaxQualification::cases()),
            'incompatibilities' => $this->catalog->incompatibilities(),
            'hasCiiuCatalog' => $this->catalog->hasCiiuCatalog(),
        ];
    }
}
