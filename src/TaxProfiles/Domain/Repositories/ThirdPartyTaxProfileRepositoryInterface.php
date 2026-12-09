<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Repositories;

use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\MunicipalTaxProfile;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxActivity;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxProfileVersion;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxQualificationEntry;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxResponsibility;

/** Persistencia del perfil tributario del tercero (shd_third_party_tax_* y municipales). */
interface ThirdPartyTaxProfileRepositoryInterface
{
    /** @return list<TaxProfileVersion> de la más reciente a la más antigua */
    public function versions(int $thirdPartyId): array;

    public function currentVersion(int $thirdPartyId): ?TaxProfileVersion;

    public function versionAt(int $thirdPartyId, \DateTimeImmutable $date): ?TaxProfileVersion;

    public function saveVersion(TaxProfileVersion $version, string $actorUuid): TaxProfileVersion;

    /** @return list<TaxResponsibility> */
    public function responsibilities(int $thirdPartyId): array;

    public function saveResponsibility(TaxResponsibility $responsibility, string $actorUuid): void;

    public function deleteResponsibility(string $uuid, string $actorUuid): void;

    /** @return list<TaxActivity> */
    public function activities(int $thirdPartyId): array;

    public function saveActivity(TaxActivity $activity, string $actorUuid): void;

    public function deleteActivity(string $uuid, string $actorUuid): void;

    /** @return list<TaxQualificationEntry> */
    public function qualifications(int $thirdPartyId): array;

    public function saveQualification(TaxQualificationEntry $qualification, string $actorUuid): void;

    public function deleteQualification(string $uuid, string $actorUuid): void;

    /** @return list<MunicipalTaxProfile> */
    public function municipalProfiles(int $thirdPartyId): array;

    public function saveMunicipalProfile(MunicipalTaxProfile $profile, string $actorUuid): void;

    public function deleteMunicipalProfile(string $uuid, string $actorUuid): void;

    /** Reasigna todo el perfil de un tercero a otro (unificación de terceros). */
    public function reassignThirdParty(int $fromThirdPartyId, int $toThirdPartyId): void;
}
