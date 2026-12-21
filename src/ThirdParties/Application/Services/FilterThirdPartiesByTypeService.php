<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\FilterThirdPartiesByTypeContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyOptionRepositoryInterface;

final class FilterThirdPartiesByTypeService implements FilterThirdPartiesByTypeContract
{
    public function __construct(private ThirdPartyOptionRepositoryInterface $options) {}

    public function idsWithTypes(array $thirdPartyIds, array $typeCodes): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $thirdPartyIds),
            static fn (int $id): bool => $id > 0,
        )));
        $codes = array_values(array_unique(array_filter(
            array_map(static fn (mixed $code): string => strtoupper(trim((string) $code)), $typeCodes),
            static fn (string $code): bool => $code !== '',
        )));

        if ($ids === [] || $codes === []) {
            return [];
        }

        return $this->options->idsWithTypes($ids, $codes);
    }
}
