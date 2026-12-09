<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

final class ValidateExistThirdPartyByIdentificationNumberService
{
    // Servicio para validar si un tercero existe con número de identificación (creando o editando)
    public function __construct(private ThirdPartyRepositoryInterface $repository) {}

    public function execute(array $filtersToValidate): bool
    {
        return $this->repository->identificationNumberExists($filtersToValidate);
    }
}
