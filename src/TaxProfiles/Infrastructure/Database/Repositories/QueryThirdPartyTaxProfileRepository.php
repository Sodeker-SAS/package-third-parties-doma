<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Infrastructure\Database\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\MunicipalTaxProfile;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxActivity;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxProfileVersion;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxQualificationEntry;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxResponsibility;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\ThirdPartyTaxProfileRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\MunicipalIcaRegime;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\RutFormConcept;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxActivityType;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxProfileAttributes;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxQualification;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxResidencyStatus;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxResponsibilitySource;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxValidity;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TriState;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\VatResponsibility;

/**
 * Perfil tributario del tercero sobre la base de la empresa. Borrar es borrado
 * lógico. Las responsabilidades guardan `status` según su vigencia hoy, para los
 * lectores que todavía filtran por estado.
 */
final class QueryThirdPartyTaxProfileRepository implements ThirdPartyTaxProfileRepositoryInterface
{
    private const VERSIONS = 'shd_third_party_tax_profiles';

    private const RESPONSIBILITIES = 'shd_third_party_tax_regimes_links';

    private const ACTIVITIES = 'shd_third_party_tax_activities';

    private const QUALIFICATIONS = 'shd_third_party_tax_qualifications';

    private const MUNICIPAL = 'shd_third_party_municipal_tax_profiles';

    private const MUNICIPAL_ACTIVITIES = 'shd_third_party_municipal_tax_activities';

    public function __construct(private string $connection) {}

    public function versions(int $thirdPartyId): array
    {
        return $this->table(self::VERSIONS)
            ->where('third_party_id', $thirdPartyId)
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->get()
            ->map(fn (object $row): TaxProfileVersion => $this->toVersion($row))
            ->all();
    }

    public function currentVersion(int $thirdPartyId): ?TaxProfileVersion
    {
        $row = $this->table(self::VERSIONS)->where('third_party_id', $thirdPartyId)->whereNull('valid_to')->orderByDesc('valid_from')->first();

        return $row ? $this->toVersion($row) : null;
    }

    public function versionAt(int $thirdPartyId, \DateTimeImmutable $date): ?TaxProfileVersion
    {
        $day = $date->format('Y-m-d');
        $row = $this->table(self::VERSIONS)
            ->where('third_party_id', $thirdPartyId)
            ->where('valid_from', '<=', $day)
            ->where(static fn (Builder $q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $day))
            ->orderByDesc('valid_from')
            ->first();

        return $row ? $this->toVersion($row) : null;
    }

    public function saveVersion(TaxProfileVersion $version, string $actorUuid): TaxProfileVersion
    {
        $a = $version->attributes();
        $values = [
            'third_party_id' => $version->thirdPartyId,
            'valid_from' => $version->validFrom()->format('Y-m-d'),
            'valid_to' => $version->validTo()?->format('Y-m-d'),
            'taxpayer_type_id' => $a->taxpayerTypeId,
            'vat_responsibility' => $a->vatResponsibility?->value,
            'legislation_type_id' => $a->legislationTypeId,
            'income_tax_filer' => $a->incomeTaxFiler->value,
            'tax_residency_status' => $a->taxResidencyStatus->value,
            'tax_residence_country_id' => $a->taxResidenceCountryId,
            'article_383_option' => $a->article383Option->value,
            'rut_form_number' => $a->rutFormNumber,
            'rut_form_concept' => $a->rutFormConcept?->value,
            'rut_document_date' => $a->rutDocumentDate?->format('Y-m-d'),
            'rut_generated_at' => $a->rutGeneratedAt?->format('Y-m-d'),
        ];
        $this->upsert(self::VERSIONS, $version->uuid, $values, $actorUuid);

        return $this->toVersion($this->table(self::VERSIONS)->where('uuid', $version->uuid)->first());
    }

    public function responsibilities(int $thirdPartyId): array
    {
        return $this->table(self::RESPONSIBILITIES)
            ->where('third_party_id', $thirdPartyId)
            ->orderBy('valid_from')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): TaxResponsibility => new TaxResponsibility(
                (int) $row->id,
                (string) $row->uuid,
                (int) $row->third_party_id,
                (int) $row->tax_regime_type_id,
                TaxValidity::fromStrings($row->valid_from, $row->valid_to),
                TaxResponsibilitySource::tryFrom((string) $row->source) ?? TaxResponsibilitySource::Manual,
                $row->observations,
            ))
            ->all();
    }

    public function saveResponsibility(TaxResponsibility $responsibility, string $actorUuid): void
    {
        $validity = $responsibility->validity();
        $ended = $validity->to !== null && $validity->to < new \DateTimeImmutable('today');

        $this->upsert(self::RESPONSIBILITIES, $responsibility->uuid, [
            'third_party_id' => $responsibility->thirdPartyId,
            'tax_regime_type_id' => $responsibility->taxRegimeTypeId(),
            'valid_from' => $validity->from?->format('Y-m-d'),
            'valid_to' => $validity->to?->format('Y-m-d'),
            'source' => $responsibility->source()->value,
            'observations' => $responsibility->observations(),
            'status' => $ended ? '0' : '1',
        ], $actorUuid);
    }

    public function deleteResponsibility(string $uuid, string $actorUuid): void
    {
        $this->softDelete(self::RESPONSIBILITIES, $uuid, $actorUuid);
    }

    public function activities(int $thirdPartyId): array
    {
        return $this->table(self::ACTIVITIES)
            ->where('third_party_id', $thirdPartyId)
            ->orderByRaw("CASE activity_type WHEN 'main' THEN 0 WHEN 'secondary' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): TaxActivity => new TaxActivity(
                (int) $row->id,
                (string) $row->uuid,
                (int) $row->third_party_id,
                (string) $row->ciiu_code,
                TaxActivityType::tryFrom((string) $row->activity_type) ?? TaxActivityType::Other,
                TaxValidity::fromStrings($row->start_date, $row->end_date),
            ))
            ->all();
    }

    public function saveActivity(TaxActivity $activity, string $actorUuid): void
    {
        $this->upsert(self::ACTIVITIES, $activity->uuid, [
            'third_party_id' => $activity->thirdPartyId,
            'ciiu_code' => $activity->ciiuCode(),
            'activity_type' => $activity->type()->value,
            'start_date' => $activity->validity()->from?->format('Y-m-d'),
            'end_date' => $activity->validity()->to?->format('Y-m-d'),
        ], $actorUuid);
    }

    public function deleteActivity(string $uuid, string $actorUuid): void
    {
        $this->softDelete(self::ACTIVITIES, $uuid, $actorUuid);
    }

    public function qualifications(int $thirdPartyId): array
    {
        return $this->table(self::QUALIFICATIONS)
            ->where('third_party_id', $thirdPartyId)
            ->orderBy('id')
            ->get()
            ->filter(static fn (object $row): bool => TaxQualification::tryFrom((string) $row->qualification_code) !== null)
            ->map(static fn (object $row): TaxQualificationEntry => new TaxQualificationEntry(
                (int) $row->id,
                (string) $row->uuid,
                (int) $row->third_party_id,
                TaxQualification::from((string) $row->qualification_code),
                $row->legal_basis,
                TaxValidity::fromStrings($row->valid_from, $row->valid_to),
                $row->observations,
            ))
            ->values()
            ->all();
    }

    public function saveQualification(TaxQualificationEntry $qualification, string $actorUuid): void
    {
        $this->upsert(self::QUALIFICATIONS, $qualification->uuid, [
            'third_party_id' => $qualification->thirdPartyId,
            'qualification_code' => $qualification->qualification()->value,
            'category' => $qualification->qualification()->category(),
            'legal_basis' => $qualification->legalBasis(),
            'valid_from' => $qualification->validity()->from?->format('Y-m-d'),
            'valid_to' => $qualification->validity()->to?->format('Y-m-d'),
            'observations' => $qualification->observations(),
        ], $actorUuid);
    }

    public function deleteQualification(string $uuid, string $actorUuid): void
    {
        $this->softDelete(self::QUALIFICATIONS, $uuid, $actorUuid);
    }

    public function municipalProfiles(int $thirdPartyId): array
    {
        $rows = $this->table(self::MUNICIPAL)->where('third_party_id', $thirdPartyId)->orderBy('id')->get();
        $activities = $this->table(self::MUNICIPAL_ACTIVITIES)
            ->whereIn('municipal_tax_profile_id', $rows->pluck('id')->all())
            ->orderBy('id')
            ->get()
            ->groupBy('municipal_tax_profile_id');

        return $rows->map(static fn (object $row): MunicipalTaxProfile => new MunicipalTaxProfile(
            (int) $row->id,
            (string) $row->uuid,
            (int) $row->third_party_id,
            (int) $row->city_id,
            TriState::fromNullable($row->is_ica_taxpayer),
            TriState::fromNullable($row->is_ica_withholding_agent),
            TriState::fromNullable($row->is_ica_self_withholder),
            $row->registration_number,
            MunicipalIcaRegime::tryFrom((string) $row->regime_code),
            TaxValidity::fromStrings($row->valid_from, $row->valid_to),
            ($activities[$row->id] ?? collect())->map(static fn (object $activity): array => [
                'activityCode' => (string) $activity->activity_code,
                'description' => $activity->description,
                'isMain' => (string) $activity->is_main === '1',
            ])->values()->all(),
        ))->all();
    }

    public function saveMunicipalProfile(MunicipalTaxProfile $profile, string $actorUuid): void
    {
        $this->upsert(self::MUNICIPAL, $profile->uuid, [
            'third_party_id' => $profile->thirdPartyId,
            'city_id' => $profile->cityId(),
            'is_ica_taxpayer' => $profile->isIcaTaxpayer()->value,
            'is_ica_withholding_agent' => $profile->isIcaWithholdingAgent()->value,
            'is_ica_self_withholder' => $profile->isIcaSelfWithholder()->value,
            'registration_number' => $profile->registrationNumber(),
            'regime_code' => $profile->regime()?->value,
            'valid_from' => $profile->validity()->from?->format('Y-m-d'),
            'valid_to' => $profile->validity()->to?->format('Y-m-d'),
            'status' => '1',
        ], $actorUuid);

        $profileId = (int) $this->table(self::MUNICIPAL)->where('uuid', $profile->uuid)->value('id');
        $this->table(self::MUNICIPAL_ACTIVITIES)->where('municipal_tax_profile_id', $profileId)
            ->update(['deleted_at' => now(), 'updated_by' => $actorUuid]);

        foreach ($profile->activities() as $activity) {
            $this->table(self::MUNICIPAL_ACTIVITIES)->insert([
                'uuid' => (string) Str::ulid(),
                'municipal_tax_profile_id' => $profileId,
                'activity_code' => $activity['activityCode'],
                'description' => $activity['description'],
                'is_main' => $activity['isMain'] ? '1' : '0',
                'created_by' => $actorUuid,
                'updated_by' => $actorUuid,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function deleteMunicipalProfile(string $uuid, string $actorUuid): void
    {
        $profileId = $this->table(self::MUNICIPAL)->where('uuid', $uuid)->value('id');
        if ($profileId) {
            $this->table(self::MUNICIPAL_ACTIVITIES)->where('municipal_tax_profile_id', $profileId)
                ->update(['deleted_at' => now(), 'updated_by' => $actorUuid]);
        }
        $this->softDelete(self::MUNICIPAL, $uuid, $actorUuid);
    }

    public function reassignThirdParty(int $fromThirdPartyId, int $toThirdPartyId): void
    {
        foreach ([self::ACTIVITIES, self::QUALIFICATIONS, self::MUNICIPAL] as $table) {
            $this->db()->table($table)->where('third_party_id', $fromThirdPartyId)->update(['third_party_id' => $toThirdPartyId]);
        }
        // Las versiones y responsabilidades del tercero que se unifica se retiran: manda el perfil del que queda.
        foreach ([self::VERSIONS, self::RESPONSIBILITIES] as $table) {
            $this->db()->table($table)->where('third_party_id', $fromThirdPartyId)->whereNull('deleted_at')->update(['deleted_at' => now()]);
        }
    }

    /** Filas vivas de una tabla. */
    private function table(string $table): Builder
    {
        return $this->db()->table($table)->whereNull($table.'.deleted_at');
    }

    private function db(): ConnectionInterface
    {
        return DB::connection($this->connection);
    }

    /** @param array<string, mixed> $values */
    private function upsert(string $table, string $uuid, array $values, string $actorUuid): void
    {
        $now = now();
        if ($this->db()->table($table)->where('uuid', $uuid)->exists()) {
            $this->db()->table($table)->where('uuid', $uuid)->update($values + ['updated_by' => $actorUuid, 'updated_at' => $now]);

            return;
        }

        $this->db()->table($table)->insert($values + [
            'uuid' => $uuid,
            'created_by' => $actorUuid,
            'updated_by' => $actorUuid,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function softDelete(string $table, string $uuid, string $actorUuid): void
    {
        $this->db()->table($table)->where('uuid', $uuid)->whereNull('deleted_at')
            ->update(['deleted_at' => now(), 'updated_by' => $actorUuid]);
    }

    private function toVersion(object $row): TaxProfileVersion
    {
        return new TaxProfileVersion(
            (int) $row->id,
            (string) $row->uuid,
            (int) $row->third_party_id,
            TaxValidity::date((string) $row->valid_from) ?? new \DateTimeImmutable('today'),
            TaxValidity::date($row->valid_to),
            new TaxProfileAttributes(
                taxpayerTypeId: $row->taxpayer_type_id !== null ? (int) $row->taxpayer_type_id : null,
                vatResponsibility: VatResponsibility::fromNullable($row->vat_responsibility),
                legislationTypeId: $row->legislation_type_id !== null ? (int) $row->legislation_type_id : null,
                incomeTaxFiler: TriState::fromNullable($row->income_tax_filer),
                taxResidencyStatus: TaxResidencyStatus::fromNullable($row->tax_residency_status),
                taxResidenceCountryId: $row->tax_residence_country_id !== null ? (int) $row->tax_residence_country_id : null,
                article383Option: TriState::fromNullable($row->article_383_option),
                rutFormNumber: $row->rut_form_number,
                rutFormConcept: RutFormConcept::tryFrom((string) $row->rut_form_concept),
                rutDocumentDate: TaxValidity::date($row->rut_document_date),
                rutGeneratedAt: TaxValidity::date($row->rut_generated_at),
            ),
        );
    }
}
