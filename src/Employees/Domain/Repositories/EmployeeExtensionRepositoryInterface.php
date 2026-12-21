<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\Repositories;

use Sodeker\ThirdParties\Employees\Domain\Entities\EmployeeExtension;
use Sodeker\ThirdParties\Employees\Domain\Entities\FamilyMember;

/** Persistencia de la extensión Empleado (`irs_employees`) y sus familiares. */
interface EmployeeExtensionRepositoryInterface
{
    public function findByThirdPartyId(int $thirdPartyId): ?EmployeeExtension;

    /** Tercero de un empleado por el uuid del empleado (rutas que usan ese uuid). */
    public function thirdPartyIdByEmployeeUuid(string $employeeUuid): ?int;

    /**
     * De los terceros dados, los que ya son empleados.
     *
     * @param  list<int>  $thirdPartyIds
     * @return list<int>
     */
    public function thirdPartyIdsWithEmployee(array $thirdPartyIds): array;

    /**
     * ¿Otro registro usa al colaborador de este tercero (contratos, nómina, vacaciones,
     * novedades…)? Sus datos propios (familiares, escolaridad) no cuentan.
     */
    public function isUsedOutsideExtension(int $thirdPartyId): bool;

    /** Borra lógicamente al colaborador del tercero y sus datos propios. */
    public function softDeleteByThirdPartyId(int $thirdPartyId, \DateTimeInterface $at): void;

    public function save(EmployeeExtension $employee, ?int $actorUserId): EmployeeExtension;

    /** @return list<FamilyMember> */
    public function familyMembers(int $employeeId): array;

    public function saveFamilyMember(FamilyMember $member): void;

    public function deleteFamilyMember(string $uuid): void;
}
