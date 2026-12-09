<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\SearchThirdPartyOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyOptionRepositoryInterface;

final class SearchThirdPartyOptionsService implements SearchThirdPartyOptionsContract
{
    public function __construct(private ThirdPartyOptionRepositoryInterface $options) {}

    public function search(string $term): array
    {
        $term = trim($term);
        if (mb_strlen($term) < self::MIN_CHARS) {
            return [];
        }

        return $this->options->searchActive($term, self::LIMIT);
    }

    public function byIds(array $ids): array
    {
        return $this->options->findByIds($ids);
    }
}
