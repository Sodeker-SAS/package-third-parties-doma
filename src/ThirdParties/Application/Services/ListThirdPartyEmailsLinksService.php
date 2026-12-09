<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyEmailsLinksListDTO;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyEmailsLinksContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyEmailsLinksListRepositoryInterface;

final class ListThirdPartyEmailsLinksService implements ListThirdPartyEmailsLinksContract
{
    public function __construct(
        private readonly ThirdPartyEmailsLinksListRepositoryInterface $repository,
    ) {}

    public function execute(?array $filters = null, bool $matchAny = false): ThirdPartyEmailsLinksListDTO
    {
        $query = $filters ?? [];
        $query['match_any'] = $matchAny;

        return ThirdPartyEmailsLinksListDTO::fromRepositoryResult($this->repository->list($query));
    }
}
