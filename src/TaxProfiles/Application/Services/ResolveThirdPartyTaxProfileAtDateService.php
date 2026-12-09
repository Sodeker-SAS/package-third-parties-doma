<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\Services;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\TaxProfileAtDateDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\ResolveThirdPartyTaxProfileAtDateContract;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\MunicipalTaxProfile;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxActivity;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxQualificationEntry;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxResponsibility;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxCatalogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\ThirdPartyTaxProfileRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxProfileMissingAttributes;

final class ResolveThirdPartyTaxProfileAtDateService implements ResolveThirdPartyTaxProfileAtDateContract
{
    public function __construct(
        private ThirdPartyTaxProfileRepositoryInterface $profiles,
        private TaxCatalogRepositoryInterface $catalog,
        private TaxProfileMissingAttributes $missing,
    ) {}

    public function execute(int $thirdPartyId, \DateTimeInterface $date): TaxProfileAtDateDTO
    {
        $day = \DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
        $version = $this->profiles->versionAt($thirdPartyId, $day);

        $regimes = [];
        foreach ($this->catalog->taxRegimeTypes() as $type) {
            $regimes[$type['id']] = $type;
        }

        $responsibilities = array_values(array_filter(
            $this->profiles->responsibilities($thirdPartyId),
            static fn (TaxResponsibility $r): bool => $r->validity()->contains($day),
        ));
        $responsibilityRows = array_values(array_filter(array_map(static fn (TaxResponsibility $r): ?array => isset($regimes[$r->taxRegimeTypeId()]) ? [
            'code' => $regimes[$r->taxRegimeTypeId()]['code'],
            'description' => $regimes[$r->taxRegimeTypeId()]['description'],
            'category' => $regimes[$r->taxRegimeTypeId()]['category'],
        ] : null, $responsibilities)));

        return new TaxProfileAtDateDTO(
            thirdPartyId: $thirdPartyId,
            date: $day->format('Y-m-d'),
            attributes: $version ? ['validFrom' => $version->validFrom()->format('Y-m-d')] + $version->attributes()->toArray() : null,
            responsibilities: $responsibilityRows,
            activities: array_values(array_map(static fn (TaxActivity $a): array => $a->toArray(), array_filter(
                $this->profiles->activities($thirdPartyId),
                static fn (TaxActivity $a): bool => $a->validity()->contains($day),
            ))),
            qualifications: array_values(array_map(static fn (TaxQualificationEntry $q): array => $q->toArray(), array_filter(
                $this->profiles->qualifications($thirdPartyId),
                static fn (TaxQualificationEntry $q): bool => $q->validity()->contains($day),
            ))),
            municipalProfiles: array_values(array_map(static fn (MunicipalTaxProfile $p): array => $p->toArray(), array_filter(
                $this->profiles->municipalProfiles($thirdPartyId),
                static fn (MunicipalTaxProfile $p): bool => $p->validity()->contains($day),
            ))),
            missing: $this->missing->for($version?->attributes(), count($responsibilityRows)),
        );
    }
}
