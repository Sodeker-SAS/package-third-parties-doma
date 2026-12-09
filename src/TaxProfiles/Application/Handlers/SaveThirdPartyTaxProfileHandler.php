<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\MunicipalTaxProfile;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxActivity;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxProfileVersion;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxQualificationEntry;
use Sodeker\ThirdParties\TaxProfiles\Domain\Entities\TaxResponsibility;
use Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions\InvalidTaxProfileException;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxCatalogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\TaxProfileAuditLogRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Repositories\ThirdPartyTaxProfileRepositoryInterface;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxProfileVersioning;
use Sodeker\ThirdParties\TaxProfiles\Domain\Services\TaxResponsibilityRules;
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
 * Guarda el perfil tributario de un tercero: la versión nacional (con historial
 * por vigencia), las responsabilidades del RUT con su vigencia, las actividades
 * CIIU y, con permiso de contabilidad, el bloque avanzado (declarante,
 * residencia fiscal, art. 383, condiciones especiales y perfiles municipales).
 * Cada cambio queda en la bitácora. Todo en una transacción.
 */
final class SaveThirdPartyTaxProfileHandler
{
    public function __construct(
        private ThirdPartyTaxProfileRepositoryInterface $profiles,
        private TaxProfileAuditLogRepositoryInterface $audit,
        private TaxCatalogRepositoryInterface $catalog,
        private TaxProfileVersioning $versioning,
        private TaxResponsibilityRules $responsibilityRules,
        private string $connection,
    ) {}

    public function handle(int $thirdPartyId, ThirdPartyTaxProfileInputDTO $input, string $actorUuid, bool $canEditAdvanced): void
    {
        DB::connection($this->connection)->transaction(function () use ($thirdPartyId, $input, $actorUuid, $canEditAdvanced): void {
            $today = new \DateTimeImmutable('today');
            $effectiveDate = TaxValidity::date($input->effectiveDate) ?? $today;
            $advanced = $input->includesAdvanced && $canEditAdvanced;

            $this->saveNationalVersion($thirdPartyId, $input, $effectiveDate, $today, $advanced, $actorUuid);
            $this->saveResponsibilities($thirdPartyId, $input, $effectiveDate, $actorUuid);

            if ($input->activities !== null) {
                $this->saveActivities($thirdPartyId, $input->activities, $actorUuid);
            }

            if ($advanced && $input->qualifications !== null) {
                $this->saveQualifications($thirdPartyId, $input->qualifications, $actorUuid);
            }

            if ($advanced && $input->municipalProfiles !== null) {
                $this->saveMunicipalProfiles($thirdPartyId, $input->municipalProfiles, $actorUuid);
            }
        });
    }

    private function saveNationalVersion(int $thirdPartyId, ThirdPartyTaxProfileInputDTO $input, \DateTimeImmutable $effectiveDate, \DateTimeImmutable $today, bool $advanced, string $actorUuid): void
    {
        $current = $this->profiles->currentVersion($thirdPartyId);
        $base = $current?->attributes() ?? TaxProfileAttributes::undetermined();

        $incoming = new TaxProfileAttributes(
            taxpayerTypeId: $input->taxpayerTypeId,
            vatResponsibility: VatResponsibility::fromNullable($input->vatResponsibility),
            legislationTypeId: $input->legislationTypeId,
            incomeTaxFiler: TriState::fromNullable($input->incomeTaxFiler),
            taxResidencyStatus: TaxResidencyStatus::fromNullable($input->taxResidencyStatus),
            taxResidenceCountryId: $input->taxResidenceCountryId,
            article383Option: TriState::fromNullable($input->article383Option),
            rutFormNumber: $input->keepRutDocument ? $base->rutFormNumber : $input->rutFormNumber,
            rutFormConcept: $input->keepRutDocument ? $base->rutFormConcept : RutFormConcept::tryFrom((string) $input->rutFormConcept),
            rutDocumentDate: $input->keepRutDocument ? $base->rutDocumentDate : TaxValidity::date($input->rutDocumentDate),
            rutGeneratedAt: $input->keepRutDocument ? $base->rutGeneratedAt : TaxValidity::date($input->rutGeneratedAt),
        );

        if (! $advanced) {
            $incoming = $incoming->withAdvancedFrom($base);
        }

        if ($incoming->taxResidencyStatus !== TaxResidencyStatus::NonResident && $incoming->taxResidenceCountryId !== null && $advanced) {
            $incoming = new TaxProfileAttributes(
                $incoming->taxpayerTypeId, $incoming->vatResponsibility, $incoming->legislationTypeId, $incoming->incomeTaxFiler,
                $incoming->taxResidencyStatus, null, $incoming->article383Option, $incoming->rutFormNumber, $incoming->rutFormConcept,
                $incoming->rutDocumentDate, $incoming->rutGeneratedAt,
            );
        }

        $decision = $this->versioning->decide($current, $incoming, $effectiveDate, $today);

        if ($decision === TaxProfileVersioning::OPEN_FIRST) {
            $version = $this->profiles->saveVersion(TaxProfileVersion::open((string) Str::ulid(), $thirdPartyId, $effectiveDate, $incoming), $actorUuid);
            $this->log($thirdPartyId, 'tax_profile', $version->uuid, 'created', null, $this->versionValues($version), $actorUuid);

            return;
        }

        if ($decision === TaxProfileVersioning::CORRECT_CURRENT && $current !== null) {
            $before = $this->versionValues($current);
            $current->correct($incoming);
            $this->profiles->saveVersion($current, $actorUuid);
            $this->log($thirdPartyId, 'tax_profile', $current->uuid, 'updated', $before, $this->versionValues($current), $actorUuid);

            return;
        }

        if ($decision === TaxProfileVersioning::CLOSE_AND_OPEN && $current !== null) {
            $before = $this->versionValues($current);
            $current->closeBefore($effectiveDate);
            $this->profiles->saveVersion($current, $actorUuid);
            $this->log($thirdPartyId, 'tax_profile', $current->uuid, 'closed', $before, $this->versionValues($current), $actorUuid);

            $version = $this->profiles->saveVersion(TaxProfileVersion::open((string) Str::ulid(), $thirdPartyId, $effectiveDate, $incoming), $actorUuid);
            $this->log($thirdPartyId, 'tax_profile', $version->uuid, 'created', null, $this->versionValues($version), $actorUuid);
        }
    }

    private function saveResponsibilities(int $thirdPartyId, ThirdPartyTaxProfileInputDTO $input, \DateTimeImmutable $effectiveDate, string $actorUuid): void
    {
        if ($input->responsibilities === null && $input->responsibilityIds === null) {
            return;
        }

        $types = [];
        foreach ($this->catalog->taxRegimeTypes() as $type) {
            $types[$type['id']] = $type['code'].' '.$type['description'];
        }

        $existing = [];
        foreach ($this->profiles->responsibilities($thirdPartyId) as $responsibility) {
            $existing[$responsibility->uuid] = $responsibility;
        }
        $before = array_map(static fn (TaxResponsibility $item): array => $item->toArray(), $existing);

        /** @var array<string, TaxResponsibility> $final */
        $final = [];

        if ($input->responsibilities !== null) {
            foreach ($input->responsibilities as $row) {
                $typeId = (int) ($row['taxRegimeTypeId'] ?? 0);
                if (! isset($types[$typeId])) {
                    throw new InvalidTaxProfileException('Una responsabilidad no existe en el catálogo de la empresa.');
                }
                $validity = TaxValidity::fromStrings($row['validFrom'] ?? null, $row['validTo'] ?? null);
                $source = TaxResponsibilitySource::tryFrom((string) ($row['source'] ?? '')) ?? TaxResponsibilitySource::Manual;
                $observations = isset($row['observations']) && trim((string) $row['observations']) !== '' ? trim((string) $row['observations']) : null;
                $uuid = (string) ($row['uuid'] ?? '');

                if ($uuid !== '' && isset($existing[$uuid])) {
                    $existing[$uuid]->change($typeId, $validity, $source, $observations);
                    $final[$uuid] = $existing[$uuid];

                    continue;
                }
                $new = new TaxResponsibility(null, (string) Str::ulid(), $thirdPartyId, $typeId, $validity, $source, $observations);
                $final[$new->uuid] = $new;
            }
        } else {
            $wanted = array_values(array_unique(array_filter($input->responsibilityIds ?? [], static fn (int $id): bool => isset($types[$id]))));
            $today = new \DateTimeImmutable('today');
            foreach ($existing as $uuid => $responsibility) {
                $final[$uuid] = $responsibility;
                if (! $responsibility->validity()->contains($today) || in_array($responsibility->taxRegimeTypeId(), $wanted, true)) {
                    continue;
                }
                // Ya no está vigente según la fuente: se cierra el día anterior; si empezó
                // ese mismo día o después, se quita.
                $from = $responsibility->validity()->from;
                if ($from !== null && $from >= $effectiveDate) {
                    unset($final[$uuid]);

                    continue;
                }
                $responsibility->endBefore($effectiveDate);
            }
            $open = array_map(
                static fn (TaxResponsibility $item): int => $item->taxRegimeTypeId(),
                array_filter($final, static fn (TaxResponsibility $item): bool => $item->validity()->contains($today))
            );
            foreach ($wanted as $typeId) {
                if (in_array($typeId, $open, true)) {
                    continue;
                }
                $new = new TaxResponsibility(null, (string) Str::ulid(), $thirdPartyId, $typeId, new TaxValidity($effectiveDate, null), TaxResponsibilitySource::Manual, null);
                $final[$new->uuid] = $new;
            }
        }

        $this->responsibilityRules->assertValid(array_values($final), $this->catalog->incompatibilities(), $types);

        foreach ($final as $uuid => $responsibility) {
            $after = $responsibility->toArray();
            if (isset($before[$uuid]) && $before[$uuid] === $after) {
                continue;
            }
            $this->profiles->saveResponsibility($responsibility, $actorUuid);
            $this->log($thirdPartyId, 'tax_responsibility', $uuid, isset($before[$uuid]) ? 'updated' : 'created', $before[$uuid] ?? null, $after, $actorUuid);
        }

        foreach (array_diff_key($existing, $final) as $uuid => $responsibility) {
            $this->profiles->deleteResponsibility($uuid, $actorUuid);
            $this->log($thirdPartyId, 'tax_responsibility', $uuid, 'deleted', $before[$uuid], null, $actorUuid);
        }
    }

    /** @param list<array<string, mixed>> $rows */
    private function saveActivities(int $thirdPartyId, array $rows, string $actorUuid): void
    {
        $existing = [];
        foreach ($this->profiles->activities($thirdPartyId) as $activity) {
            $existing[$activity->uuid] = $activity;
        }
        $before = array_map(static fn (TaxActivity $item): array => $item->toArray(), $existing);

        $codes = [];
        $final = [];
        $mainCount = 0;
        foreach ($rows as $row) {
            $code = preg_replace('/\D/', '', (string) ($row['ciiuCode'] ?? '')) ?? '';
            if ($code === '') {
                continue;
            }
            if (strlen($code) !== 4) {
                throw new InvalidTaxProfileException("El código CIIU {$code} debe tener cuatro dígitos.");
            }
            $type = TaxActivityType::tryFrom((string) ($row['activityType'] ?? '')) ?? TaxActivityType::Other;
            $validity = TaxValidity::fromStrings($row['startDate'] ?? null, $row['endDate'] ?? null);
            if ($type === TaxActivityType::Main && $validity->to === null) {
                $mainCount++;
            }
            $codes[] = $code;
            $uuid = (string) ($row['uuid'] ?? '');
            if ($uuid !== '' && isset($existing[$uuid])) {
                $existing[$uuid]->change($code, $type, $validity);
                $final[$uuid] = $existing[$uuid];

                continue;
            }
            $new = new TaxActivity(null, (string) Str::ulid(), $thirdPartyId, $code, $type, $validity);
            $final[$new->uuid] = $new;
        }

        if ($mainCount > 1) {
            throw new InvalidTaxProfileException('El tercero solo puede tener una actividad principal vigente.');
        }

        if ($codes !== [] && $this->catalog->hasCiiuCatalog()) {
            $unknown = array_diff(array_unique($codes), array_keys($this->catalog->ciiuDescriptions($codes)));
            if ($unknown !== []) {
                throw new InvalidTaxProfileException('Códigos CIIU que no existen en el catálogo: '.implode(', ', $unknown).'.');
            }
        }

        $this->persistRows($thirdPartyId, 'tax_activity', $existing, $final, $before, fn ($item) => $this->profiles->saveActivity($item, $actorUuid), fn (string $uuid) => $this->profiles->deleteActivity($uuid, $actorUuid), $actorUuid);
    }

    /** @param list<array<string, mixed>> $rows */
    private function saveQualifications(int $thirdPartyId, array $rows, string $actorUuid): void
    {
        $existing = [];
        foreach ($this->profiles->qualifications($thirdPartyId) as $qualification) {
            $existing[$qualification->uuid] = $qualification;
        }
        $before = array_map(static fn (TaxQualificationEntry $item): array => $item->toArray(), $existing);

        $final = [];
        foreach ($rows as $row) {
            $qualification = TaxQualification::tryFrom((string) ($row['qualificationCode'] ?? ''));
            if ($qualification === null) {
                continue;
            }
            $validity = TaxValidity::fromStrings($row['validFrom'] ?? null, $row['validTo'] ?? null);
            $legalBasis = isset($row['legalBasis']) && trim((string) $row['legalBasis']) !== '' ? trim((string) $row['legalBasis']) : null;
            $observations = isset($row['observations']) && trim((string) $row['observations']) !== '' ? trim((string) $row['observations']) : null;
            $uuid = (string) ($row['uuid'] ?? '');
            if ($uuid !== '' && isset($existing[$uuid])) {
                $existing[$uuid]->change($qualification, $legalBasis, $validity, $observations);
                $final[$uuid] = $existing[$uuid];

                continue;
            }
            $new = new TaxQualificationEntry(null, (string) Str::ulid(), $thirdPartyId, $qualification, $legalBasis, $validity, $observations);
            $final[$new->uuid] = $new;
        }

        $this->persistRows($thirdPartyId, 'tax_qualification', $existing, $final, $before, fn ($item) => $this->profiles->saveQualification($item, $actorUuid), fn (string $uuid) => $this->profiles->deleteQualification($uuid, $actorUuid), $actorUuid);
    }

    /** @param list<array<string, mixed>> $rows */
    private function saveMunicipalProfiles(int $thirdPartyId, array $rows, string $actorUuid): void
    {
        $existing = [];
        foreach ($this->profiles->municipalProfiles($thirdPartyId) as $profile) {
            $existing[$profile->uuid] = $profile;
        }
        $before = array_map(static fn (MunicipalTaxProfile $item): array => $item->toArray(), $existing);

        $final = [];
        foreach ($rows as $row) {
            $cityId = (int) ($row['cityId'] ?? 0);
            if ($cityId <= 0) {
                continue;
            }
            $activities = array_values(array_filter(array_map(static fn ($activity): ?array => is_array($activity) && trim((string) ($activity['activityCode'] ?? '')) !== '' ? [
                'activityCode' => trim((string) $activity['activityCode']),
                'description' => isset($activity['description']) && trim((string) $activity['description']) !== '' ? trim((string) $activity['description']) : null,
                'isMain' => (bool) ($activity['isMain'] ?? false),
            ] : null, (array) ($row['activities'] ?? []))));
            $args = [
                $cityId,
                TriState::fromNullable($row['isIcaTaxpayer'] ?? null),
                TriState::fromNullable($row['isIcaWithholdingAgent'] ?? null),
                TriState::fromNullable($row['isIcaSelfWithholder'] ?? null),
                isset($row['registrationNumber']) && trim((string) $row['registrationNumber']) !== '' ? trim((string) $row['registrationNumber']) : null,
                MunicipalIcaRegime::tryFrom((string) ($row['regimeCode'] ?? '')),
                TaxValidity::fromStrings($row['validFrom'] ?? null, $row['validTo'] ?? null),
                $activities,
            ];
            $uuid = (string) ($row['uuid'] ?? '');
            if ($uuid !== '' && isset($existing[$uuid])) {
                $existing[$uuid]->change(...$args);
                $final[$uuid] = $existing[$uuid];

                continue;
            }
            $new = new MunicipalTaxProfile(null, (string) Str::ulid(), $thirdPartyId, ...$args);
            $final[$new->uuid] = $new;
        }

        $byCity = [];
        foreach ($final as $profile) {
            foreach ($byCity[$profile->cityId()] ?? [] as $other) {
                if ($other->validity()->overlaps($profile->validity())) {
                    throw new InvalidTaxProfileException('Un municipio tiene dos perfiles de ICA con vigencias que se cruzan.');
                }
            }
            $byCity[$profile->cityId()][] = $profile;
        }

        $this->persistRows($thirdPartyId, 'municipal_tax_profile', $existing, $final, $before, fn ($item) => $this->profiles->saveMunicipalProfile($item, $actorUuid), fn (string $uuid) => $this->profiles->deleteMunicipalProfile($uuid, $actorUuid), $actorUuid);
    }

    /**
     * Guarda las filas nuevas o cambiadas, borra las que salieron y deja cada
     * movimiento en la bitácora.
     *
     * @param  array<string, object>  $existing
     * @param  array<string, object>  $final
     * @param  array<string, array<string, mixed>>  $before
     */
    private function persistRows(int $thirdPartyId, string $entityType, array $existing, array $final, array $before, callable $save, callable $delete, string $actorUuid): void
    {
        foreach ($final as $uuid => $item) {
            $after = $item->toArray();
            if (isset($before[$uuid]) && $before[$uuid] === $after) {
                continue;
            }
            $save($item);
            $this->log($thirdPartyId, $entityType, $uuid, isset($before[$uuid]) ? 'updated' : 'created', $before[$uuid] ?? null, $after, $actorUuid);
        }

        foreach (array_diff_key($existing, $final) as $uuid => $item) {
            $delete($uuid);
            $this->log($thirdPartyId, $entityType, $uuid, 'deleted', $before[$uuid] ?? null, null, $actorUuid);
        }
    }

    /** @return array<string, mixed> */
    private function versionValues(TaxProfileVersion $version): array
    {
        return $version->validity()->toArray() + $version->attributes()->toArray();
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function log(int $thirdPartyId, string $entityType, string $uuid, string $action, ?array $old, ?array $new, string $actorUuid): void
    {
        $this->audit->record($thirdPartyId, $entityType, $uuid, $action, $old, $new, $actorUuid);
    }
}
