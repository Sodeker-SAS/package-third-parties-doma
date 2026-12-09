<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Employees\Contracts\ListEmployeeOptionsContract;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeCatalogRepositoryInterface;
use Sodeker\ThirdParties\Employees\Domain\ValueObjects\Kinship;

final class ListEmployeeOptionsService implements ListEmployeeOptionsContract
{
    public function __construct(private EmployeeCatalogRepositoryInterface $catalog) {}

    public function execute(): array
    {
        return [
            'genders' => $this->catalog->genders(),
            'bloodTypes' => $this->catalog->bloodTypes(),
            'accountTypes' => $this->catalog->accountTypes(),
            'contributingTypes' => $this->catalog->contributingTypes(),
            'arlLevels' => $this->catalog->arlLevels(),
            'kinships' => Kinship::options(),
        ];
    }
}
