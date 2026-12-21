<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\SearchThirdPartyOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyOptionRepositoryInterface;

final class SearchThirdPartyOptionsService implements SearchThirdPartyOptionsContract
{
    public function __construct(private ThirdPartyOptionRepositoryInterface $options) {}

    public function search(string $term, ?array $typeCodes = null): array
    {
        $term = trim($term);
        if (mb_strlen($term) < self::MIN_CHARS) {
            return [];
        }

        if ($typeCodes !== null) {
            $typeCodes = array_values(array_unique(array_filter(
                array_map(static fn (mixed $code): string => strtoupper(trim((string) $code)), $typeCodes),
                static fn (string $code): bool => $code !== '',
            )));

            // Se pidió filtrar por tipo y no quedó ninguno: no se ofrece nada.
            if ($typeCodes === []) {
                return [];
            }
        }

        return $this->options->searchActive($term, self::LIMIT, $typeCodes);
    }

    public function byIds(array $ids): array
    {
        return $this->options->findByIds($ids);
    }
}
