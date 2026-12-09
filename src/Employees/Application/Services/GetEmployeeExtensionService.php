<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Employees\Application\DTOs\EmployeeExtensionDTO;
use Sodeker\ThirdParties\Employees\Contracts\GetEmployeeExtensionContract;
use Sodeker\ThirdParties\Employees\Domain\Entities\FamilyMember;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeCatalogRepositoryInterface;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Contracts\SearchThirdPartyOptionsContract;

final class GetEmployeeExtensionService implements GetEmployeeExtensionContract
{
    /** Campos que apuntan a un tercero: banco y entidades de seguridad social. */
    private const ENTITY_FIELDS = ['bankId', 'epsId', 'arlId', 'afpId', 'ccfId', 'layoffId'];

    public function __construct(
        private EmployeeExtensionRepositoryInterface $employees,
        private EmployeeCatalogRepositoryInterface $catalog,
        private SearchThirdPartyOptionsContract $thirdParties,
    ) {}

    public function execute(int $thirdPartyId): ?EmployeeExtensionDTO
    {
        $employee = $this->employees->findByThirdPartyId($thirdPartyId);
        if ($employee === null || $employee->id === null) {
            return null;
        }

        $data = $employee->data();
        $find = static fn (array $options, ?int $id): ?string => $id === null ? null : (collect($options)->firstWhere('id', $id)['description'] ?? null);
        $entities = $this->thirdParties->byIds(array_values(array_filter([$data->bankId, $data->epsId, $data->arlId, $data->afpId, $data->ccfId, $data->layoffId])));
        $costCenter = $this->catalog->costCenterOption($data->costCenterCode);

        // Opción guardada de cada autocompletar, para pintarla al editar.
        $selected = ['costCenterCode' => $costCenter];
        foreach (self::ENTITY_FIELDS as $field) {
            $selected[$field] = $entities[$data->{$field}] ?? null;
        }

        $labels = [
            'genderId' => $find($this->catalog->genders(), $data->genderId),
            'bloodTypeId' => $find($this->catalog->bloodTypes(), $data->bloodTypeId),
            'accountTypeId' => $find($this->catalog->accountTypes(), $data->accountTypeId),
            'contributingTypeId' => $find($this->catalog->contributingTypes(), $data->contributingTypeId),
            'levelArl' => $find($this->catalog->arlLevels(), $data->levelArl),
            'costCenterCode' => $costCenter === null ? null : trim($costCenter['code'].' '.$costCenter['name']),
        ];
        foreach (self::ENTITY_FIELDS as $field) {
            $labels[$field] = $selected[$field]['name'] ?? null;
        }

        return new EmployeeExtensionDTO(
            id: (int) $employee->id,
            uuid: $employee->uuid,
            thirdPartyId: $thirdPartyId,
            status: $employee->status(),
            data: $data->toArray(),
            labels: $labels,
            selected: $selected,
            familyMembers: array_map(static fn (FamilyMember $member): array => ['uuid' => $member->uuid] + $member->toArray() + [
                'kinshipLabel' => $member->kinship()->label(),
            ], $this->employees->familyMembers((int) $employee->id)),
        );
    }
}
