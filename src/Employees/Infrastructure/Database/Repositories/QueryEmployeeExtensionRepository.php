<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\Employees\Domain\Entities\EmployeeExtension;
use Sodeker\ThirdParties\Employees\Domain\Entities\FamilyMember;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\Employees\Domain\ValueObjects\EmployeeData;
use Sodeker\ThirdParties\Employees\Domain\ValueObjects\Kinship;
use Sodeker\ThirdParties\Support\Database\TableReferences;

/**
 * `irs_employees` e `irs_employees_family_members`. `created_by` y `updated_by`
 * de estas tablas son enteros (id del usuario), no el uuid: se respeta la tabla.
 *
 * Al eliminar el tercero, lo que apunta a `irs_employees.id` (llaves foráneas de la
 * base y las referencias sin llave de la configuración) cuenta como uso del
 * colaborador, salvo sus tablas propias, que se borran lógicamente con él.
 */
final class QueryEmployeeExtensionRepository implements EmployeeExtensionRepositoryInterface
{
    private const EMPLOYEES = 'irs_employees';

    private const FAMILY = 'irs_employees_family_members';

    /** Campo del dominio → columna. */
    private const COLUMNS = [
        'birthDate' => 'birth_date',
        'genderId' => 'gender_id',
        'bloodTypeId' => 'blood_type_id',
        'payrollEmail' => 'corporate_email',
        'costCenterCode' => 'cost_center_code',
        'bankId' => 'bank_id',
        'accountTypeId' => 'account_type_id',
        'accountNumber' => 'account_number',
        'epsId' => 'eps_id',
        'affiliationDateEps' => 'affiliation_date_eps',
        'arlId' => 'arl_id',
        'affiliationDateArl' => 'affiliation_date_arl',
        'levelArl' => 'level_arl',
        'afpId' => 'afp_id',
        'affiliationDateAfp' => 'affiliation_date_afp',
        'ccfId' => 'ccf_id',
        'affiliationDateCcf' => 'affiliation_date_ccf',
        'layoffId' => 'layoff_id',
        'affiliationDateLayoff' => 'affiliation_date_layoff',
        'contributingTypeId' => 'health_insurance_type_id',
        'contributingSubTypeId' => 'health_insurance_subtype_id',
        'pants' => 'pants',
        'shirts' => 'shirts',
        'shoes' => 'shoes',
        'sizesDate' => 'sizes_date',
    ];

    /**
     * @param  list<string>  $ownTables  tablas con los datos propios del colaborador (no cuentan como uso)
     * @param  array<string, list<string>|string>  $extraReferences  tabla => columnas que apuntan al colaborador sin llave foránea
     */
    public function __construct(
        private string $connection,
        private array $ownTables = [],
        private array $extraReferences = [],
    ) {}

    public function findByThirdPartyId(int $thirdPartyId): ?EmployeeExtension
    {
        $row = DB::connection($this->connection)->table(self::EMPLOYEES)
            ->where('third_party_id', $thirdPartyId)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();

        if ($row === null) {
            return null;
        }

        $data = [];
        foreach (self::COLUMNS as $field => $column) {
            $data[$field] = $row->{$column};
        }

        return new EmployeeExtension((int) $row->id, (string) $row->uuid, (int) $row->third_party_id, EmployeeData::fromArray($data), (string) $row->status);
    }

    public function thirdPartyIdByEmployeeUuid(string $employeeUuid): ?int
    {
        $id = DB::connection($this->connection)->table(self::EMPLOYEES)->where('uuid', $employeeUuid)->whereNull('deleted_at')->value('third_party_id');

        return $id !== null ? (int) $id : null;
    }

    public function thirdPartyIdsWithEmployee(array $thirdPartyIds): array
    {
        if ($thirdPartyIds === []) {
            return [];
        }

        return DB::connection($this->connection)->table(self::EMPLOYEES)
            ->whereIn('third_party_id', $thirdPartyIds)
            ->whereNull('deleted_at')
            ->pluck('third_party_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function save(EmployeeExtension $employee, ?int $actorUserId): EmployeeExtension
    {
        $values = [];
        foreach (self::COLUMNS as $field => $column) {
            $values[$column] = $employee->data()->valueOf($field);
        }
        $values['third_party_id'] = $employee->thirdPartyId;
        $values['status'] = $employee->status();

        $db = DB::connection($this->connection);
        $now = now();
        if ($employee->id !== null) {
            $db->table(self::EMPLOYEES)->where('id', $employee->id)->update($values + ['updated_by' => $actorUserId, 'updated_at' => $now]);

            return $employee;
        }

        $id = $db->table(self::EMPLOYEES)->insertGetId($values + [
            'uuid' => $employee->uuid,
            'created_by' => $actorUserId,
            'updated_by' => $actorUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return new EmployeeExtension((int) $id, $employee->uuid, $employee->thirdPartyId, $employee->data(), $employee->status());
    }

    public function familyMembers(int $employeeId): array
    {
        return DB::connection($this->connection)->table(self::FAMILY)
            ->where('employee_id', $employeeId)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): FamilyMember => new FamilyMember(
                (int) $row->id,
                (string) $row->uuid,
                (int) $row->employee_id,
                (string) $row->identification,
                (string) $row->full_name,
                Kinship::tryFrom((string) $row->kinship) ?? Kinship::Otro,
                $row->gender_id !== null ? (int) $row->gender_id : null,
                $row->phone,
                $row->birth_date ? substr((string) $row->birth_date, 0, 10) : null,
                (bool) $row->is_eps_beneficiary,
                (bool) $row->is_ccf_beneficiary,
            ))
            ->all();
    }

    public function saveFamilyMember(FamilyMember $member): void
    {
        $data = $member->toArray();
        $values = [
            'employee_id' => $member->employeeId,
            'identification' => $data['identification'],
            'full_name' => $data['fullName'],
            'kinship' => $data['kinship'],
            'gender_id' => $data['genderId'],
            'phone' => $data['phone'],
            'birth_date' => $data['birthDate'],
            'is_eps_beneficiary' => $data['isEpsBeneficiary'],
            'is_ccf_beneficiary' => $data['isCcfBeneficiary'],
            'updated_at' => now(),
        ];
        $db = DB::connection($this->connection);
        if ($db->table(self::FAMILY)->where('uuid', $member->uuid)->exists()) {
            $db->table(self::FAMILY)->where('uuid', $member->uuid)->update($values);

            return;
        }
        $db->table(self::FAMILY)->insert($values + ['uuid' => $member->uuid, 'created_at' => now()]);
    }

    public function deleteFamilyMember(string $uuid): void
    {
        DB::connection($this->connection)->table(self::FAMILY)->where('uuid', $uuid)->whereNull('deleted_at')->update(['deleted_at' => now()]);
    }

    public function isUsedOutsideExtension(int $thirdPartyId): bool
    {
        $ids = $this->employeeIds($thirdPartyId);
        if ($ids === []) {
            return false;
        }

        $db = DB::connection($this->connection);
        $uses = array_values(array_filter(
            TableReferences::to($db, self::EMPLOYEES, $this->extraReferences),
            fn (array $reference): bool => ! in_array($reference['table'], $this->ownTables, true),
        ));

        return TableReferences::anyLive($db, $uses, $ids);
    }

    public function softDeleteByThirdPartyId(int $thirdPartyId, \DateTimeInterface $at): void
    {
        $ids = $this->employeeIds($thirdPartyId);
        if ($ids === []) {
            return;
        }

        $db = DB::connection($this->connection);
        $own = array_values(array_filter(
            TableReferences::to($db, self::EMPLOYEES, $this->extraReferences),
            fn (array $reference): bool => in_array($reference['table'], $this->ownTables, true),
        ));

        TableReferences::softDelete($db, $own, $ids, $at);
        $db->table(self::EMPLOYEES)->whereIn('id', $ids)->whereNull('deleted_at')->update(['deleted_at' => $at]);
    }

    /**
     * Colaboradores vigentes del tercero (sin la tabla, ninguno: la empresa no tiene Iris).
     *
     * @return list<int>
     */
    private function employeeIds(int $thirdPartyId): array
    {
        $db = DB::connection($this->connection);
        if (! $db->getSchemaBuilder()->hasTable(self::EMPLOYEES)) {
            return [];
        }

        return $db->table(self::EMPLOYEES)
            ->where('third_party_id', $thirdPartyId)
            ->whereNull('deleted_at')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }
}
