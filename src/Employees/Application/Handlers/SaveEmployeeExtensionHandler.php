<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\Catalog\Contracts\BaseThirdPartyType;
use Sodeker\ThirdParties\Employees\Contracts\SyncEmployeeUserContract;
use Sodeker\ThirdParties\Employees\Domain\Entities\EmployeeExtension;
use Sodeker\ThirdParties\Employees\Domain\Entities\FamilyMember;
use Sodeker\ThirdParties\Employees\Domain\Exceptions\InvalidEmployeeExtensionException;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\Employees\Domain\ValueObjects\EmployeeData;
use Sodeker\ThirdParties\Employees\Domain\ValueObjects\Kinship;
use Sodeker\ThirdParties\ThirdParties\Contracts\FilterThirdPartiesByTypeContract;

/**
 * Guarda la extensión Empleado de un tercero (crea o actualiza) con sus
 * familiares, en la transacción del tercero. Al confirmar, sincroniza el usuario
 * DOMA del empleado; si eso falla, se registra y no revierte nada.
 *
 * Cada entidad (banco, EPS, ARL, AFP, CCF y cesantías) debe ser un tercero de su tipo
 * base: el formulario solo lista esos terceros, y aquí se valida de nuevo (SEM-17).
 */
final class SaveEmployeeExtensionHandler
{
    /** Campo de la entidad => tipo tercero base que debe tener su tercero. */
    private const ENTITY_TYPES = [
        'bankId' => BaseThirdPartyType::Bank,
        'epsId' => BaseThirdPartyType::Eps,
        'arlId' => BaseThirdPartyType::Arl,
        'afpId' => BaseThirdPartyType::Afp,
        'ccfId' => BaseThirdPartyType::Ccf,
        'layoffId' => BaseThirdPartyType::Severance,
    ];

    public function __construct(
        private EmployeeExtensionRepositoryInterface $employees,
        private SyncEmployeeUserContract $users,
        private FilterThirdPartiesByTypeContract $thirdPartyTypes,
        private string $connection,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>  $requiredFields
     */
    public function handle(int $thirdPartyId, array $payload, array $requiredFields, string $actorUuid, ?int $actorUserId): void
    {
        $db = DB::connection($this->connection);

        $db->transaction(function () use ($thirdPartyId, $payload, $requiredFields, $actorUserId): void {
            $data = EmployeeData::fromArray($payload);
            $this->assertEntityTypes($data);
            $employee = $this->employees->findByThirdPartyId($thirdPartyId);

            if ($employee === null) {
                $employee = EmployeeExtension::create((string) Str::ulid(), $thirdPartyId, $data, $requiredFields);
            } else {
                $employee->change($data, $requiredFields);
            }

            $saved = $this->employees->save($employee, $actorUserId);

            if (array_key_exists('familyMembers', $payload) && is_array($payload['familyMembers'])) {
                $this->syncFamilyMembers((int) $saved->id, $payload['familyMembers']);
            }
        });

        $db->afterCommit(function () use ($thirdPartyId, $actorUuid): void {
            try {
                $this->users->sync($thirdPartyId, $actorUuid);
            } catch (\Throwable $exception) {
                Log::warning('employees.user_sync_failed', ['third_party_id' => $thirdPartyId, 'error' => $exception->getMessage()]);
            }
        });
    }

    /** Cada entidad elegida debe ser un tercero de su tipo base. */
    private function assertEntityTypes(EmployeeData $data): void
    {
        $messages = [];
        foreach (self::ENTITY_TYPES as $field => $type) {
            $id = $data->{$field};
            if ($id === null || $id <= 0) {
                continue;
            }
            if ($this->thirdPartyTypes->idsWithTypes([$id], [$type->value]) === []) {
                $messages[$field] = 'Debe ser un tercero de tipo '.$type->defaultName().'.';
            }
        }

        if ($messages !== []) {
            throw InvalidEmployeeExtensionException::wrongEntityType($messages);
        }
    }

    /** @param list<mixed> $rows */
    private function syncFamilyMembers(int $employeeId, array $rows): void
    {
        $existing = [];
        foreach ($this->employees->familyMembers($employeeId) as $member) {
            $existing[$member->uuid] = $member;
        }

        $kept = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $kinship = Kinship::tryFrom((string) ($row['kinship'] ?? ''));
            if ($kinship === null) {
                throw new InvalidEmployeeExtensionException('El parentesco de un familiar no es válido.');
            }
            $args = [
                mb_substr(trim((string) ($row['identification'] ?? '')), 0, 20),
                mb_substr(trim((string) ($row['fullName'] ?? '')), 0, 150),
                $kinship,
                ($row['genderId'] ?? null) ? (int) $row['genderId'] : null,
                ($row['phone'] ?? null) ? mb_substr(trim((string) $row['phone']), 0, 20) : null,
                ($row['birthDate'] ?? null) ? substr((string) $row['birthDate'], 0, 10) : null,
                (bool) ($row['isEpsBeneficiary'] ?? false),
                (bool) ($row['isCcfBeneficiary'] ?? false),
            ];
            $uuid = (string) ($row['uuid'] ?? '');

            if ($uuid !== '' && isset($existing[$uuid])) {
                $existing[$uuid]->change(...$args);
                $this->employees->saveFamilyMember($existing[$uuid]);
                $kept[$uuid] = true;

                continue;
            }

            $member = new FamilyMember(null, (string) Str::ulid(), $employeeId, ...$args);
            $this->employees->saveFamilyMember($member);
            $kept[$member->uuid] = true;
        }

        foreach (array_diff_key($existing, $kept) as $uuid => $member) {
            $this->employees->deleteFamilyMember($uuid);
        }
    }
}
