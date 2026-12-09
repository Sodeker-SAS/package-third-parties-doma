<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\Services;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\GetThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\MunicipalTaxProfile;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxActivity;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxProfileVersion;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxQualificationEntry;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxResponsibility;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxCatalogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxProfileAuditLogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\ThirdPartyTaxProfileRepositoryInterface;

/** Perfil tributario de un tercero, con nombres listos para mostrar. */
final class GetThirdPartyTaxProfileService implements GetThirdPartyTaxProfileContract
{
    public function __construct(
        private ThirdPartyTaxProfileRepositoryInterface $profiles,
        private TaxProfileAuditLogRepositoryInterface $audit,
        private TaxCatalogRepositoryInterface $catalog,
    ) {}

    public function execute(int $thirdPartyId): ThirdPartyTaxProfileDTO
    {
        $today = new \DateTimeImmutable('today');
        $versions = $this->profiles->versions($thirdPartyId);
        $responsibilities = $this->profiles->responsibilities($thirdPartyId);
        $activities = $this->profiles->activities($thirdPartyId);
        $qualifications = $this->profiles->qualifications($thirdPartyId);
        $municipal = $this->profiles->municipalProfiles($thirdPartyId);

        $taxpayers = $this->catalog->descriptions('taxpayer_types', array_map(static fn (TaxProfileVersion $v) => (int) $v->attributes()->taxpayerTypeId, $versions));
        $legislations = $this->catalog->descriptions('legislation_types', array_map(static fn (TaxProfileVersion $v) => (int) $v->attributes()->legislationTypeId, $versions));
        $countries = $this->catalog->descriptions('countries', array_map(static fn (TaxProfileVersion $v) => (int) $v->attributes()->taxResidenceCountryId, $versions));
        $cities = $this->catalog->descriptions('cities', array_map(static fn (MunicipalTaxProfile $p) => $p->cityId(), $municipal));
        $regimes = [];
        foreach ($this->catalog->taxRegimeTypes() as $type) {
            $regimes[$type['id']] = $type;
        }
        $ciiu = $this->catalog->ciiuDescriptions(array_map(static fn (TaxActivity $a) => $a->ciiuCode(), $activities));

        $versionRows = array_map(function (TaxProfileVersion $version) use ($taxpayers, $legislations, $countries): array {
            $a = $version->attributes();

            return ['uuid' => $version->uuid, 'isCurrent' => $version->isCurrent()] + $version->validity()->toArray() + $a->toArray() + [
                'taxpayerType' => $taxpayers[$a->taxpayerTypeId] ?? null,
                'vatResponsibilityLabel' => $a->vatResponsibility?->label(),
                'legislationType' => $legislations[$a->legislationTypeId] ?? null,
                'incomeTaxFilerLabel' => $a->incomeTaxFiler->label(),
                'taxResidencyStatusLabel' => $a->taxResidencyStatus->label(),
                'taxResidenceCountry' => $countries[$a->taxResidenceCountryId] ?? null,
                'article383OptionLabel' => $a->article383Option->label(),
                'rutFormConceptLabel' => $a->rutFormConcept?->label(),
            ];
        }, $versions);

        $current = null;
        foreach ($versionRows as $row) {
            if ($row['isCurrent']) {
                $current = $row;
                break;
            }
        }

        return new ThirdPartyTaxProfileDTO(
            thirdPartyId: $thirdPartyId,
            current: $current,
            versions: $versionRows,
            responsibilities: array_map(static fn (TaxResponsibility $r): array => ['uuid' => $r->uuid] + $r->toArray() + [
                'code' => $regimes[$r->taxRegimeTypeId()]['code'] ?? null,
                'description' => $regimes[$r->taxRegimeTypeId()]['description'] ?? null,
                'isCurrent' => $r->validity()->contains($today),
            ], $responsibilities),
            activities: array_map(static fn (TaxActivity $a): array => ['uuid' => $a->uuid] + $a->toArray() + [
                'description' => $ciiu[$a->ciiuCode()] ?? null,
                'activityTypeLabel' => $a->type()->label(),
                'isCurrent' => $a->validity()->contains($today),
            ], $activities),
            qualifications: array_map(static fn (TaxQualificationEntry $q): array => ['uuid' => $q->uuid] + $q->toArray() + [
                'label' => $q->qualification()->label(),
                'isCurrent' => $q->validity()->contains($today),
            ], $qualifications),
            municipalProfiles: array_map(static fn (MunicipalTaxProfile $p): array => ['uuid' => $p->uuid] + $p->toArray() + [
                'city' => $cities[$p->cityId()] ?? null,
                'regimeLabel' => $p->regime()?->label(),
                'isCurrent' => $p->validity()->contains($today),
            ], $municipal),
            auditLog: $this->audit->history($thirdPartyId, 50),
        );
    }
}
