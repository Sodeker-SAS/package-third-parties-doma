<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SuggestThirdPartiesByIdentificationService;

/**
 * Sugerencias de terceros al crear un colaborador, con `inModule` en los que
 * ya son colaboradores: esos no se pueden volver a crear.
 */
final class SuggestEmployeeThirdPartiesService
{
    public function __construct(
        private SuggestThirdPartiesByIdentificationService $suggestions,
        private EmployeeExtensionRepositoryInterface $employees,
    ) {}

    /**
     * @return list<array{id: int, uuid: string, fullName: string, searchName: string, identificationNumber: string, status: string, types: list<string>, inModule: bool}>
     */
    public function execute(string $identificationNumber): array
    {
        $rows = $this->suggestions->execute($identificationNumber);
        $employees = $this->employees->thirdPartyIdsWithEmployee(array_column($rows, 'id'));

        return array_map(static fn (array $row): array => $row + [
            'inModule' => in_array($row['id'], $employees, true),
        ], $rows);
    }
}
