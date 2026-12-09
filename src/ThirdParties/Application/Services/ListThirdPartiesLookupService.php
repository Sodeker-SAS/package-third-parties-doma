<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartiesListDTO;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartiesContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartiesListRepositoryInterface;

/**
 * Implementación del contrato shared de listado de terceros. Sin `match` ni
 * `$listing`: el módulo dueño ES el listado. Arma el query y delega en el
 * repositorio de listado.
 */
final class ListThirdPartiesLookupService implements ListThirdPartiesContract
{
    public function __construct(
        private readonly ThirdPartiesListRepositoryInterface $repository,
    ) {}

    public function execute(?array $filters = null, bool $matchAny = false): ThirdPartiesListDTO
    {
        $query = $filters ?? [];
        $query['match_any'] = $matchAny;

        return ThirdPartiesListDTO::fromRepositoryResult($this->repository->list($query));
    }
}
