<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Support\Search;

interface SearchRepositoryInterface
{
    public function search(
        string $query,
        array $fields,
        int $limit,
        array $selectFields = [],
        array $filters = []
    ): array;
}
