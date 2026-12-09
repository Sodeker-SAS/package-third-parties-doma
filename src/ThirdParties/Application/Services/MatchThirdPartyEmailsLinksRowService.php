<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Contracts\MatchThirdPartyEmailsLinksRowContract;

final class MatchThirdPartyEmailsLinksRowService implements MatchThirdPartyEmailsLinksRowContract
{
    public function matchByField(array $rows, string $field, mixed $expectedValue): ?array
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            if (($row[$field] ?? null) === $expectedValue) {
                return $row;
            }
        }

        return null;
    }
}
