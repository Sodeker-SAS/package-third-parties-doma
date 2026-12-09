<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Application\Services;

use Sodeker\ThirdParties\Employees\Contracts\GetEmployeeExtensionContract;
use Sodeker\ThirdParties\Employees\Contracts\ListEmployeeOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionViewContract;

/** Pestaña Colaborador en el formulario y la ficha de Terceros. */
final class EmployeeExtensionViewService implements ThirdPartyExtensionViewContract
{
    public function __construct(
        private ListEmployeeOptionsContract $options,
        private GetEmployeeExtensionContract $employees,
    ) {}

    public function formCode(): string
    {
        return 'employees';
    }

    public function options(): array
    {
        return $this->options->execute();
    }

    public function state(int $thirdPartyId, bool $forForm): ?array
    {
        $employee = $this->employees->execute($thirdPartyId);
        if ($employee === null) {
            return null;
        }

        return $forForm ? $employee->toFormState() : $employee->toArray();
    }
}
