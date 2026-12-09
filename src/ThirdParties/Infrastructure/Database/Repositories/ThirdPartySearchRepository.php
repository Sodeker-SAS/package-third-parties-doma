<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Sodeker\ThirdParties\Support\Search\BaseSearchRepository;
use Sodeker\ThirdParties\Support\Search\SearchRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models\ThirdParty;

/**
 * Permite consultar terceros con la misma firma genérica que `BaseSearchRepository::search()`.
 * Lo usan los campos dinámicos del módulo Entities cuando un campo tipo autocomplete o select
 * apunta a `related_table_name = shd_third_parties`.
 */
final class ThirdPartySearchRepository extends BaseSearchRepository implements SearchRepositoryInterface
{
    protected function model(): string
    {
        return ThirdParty::class;
    }

    /** @return list<array{0: string, 1: string}> */
    protected function searchOrderColumns(): array
    {
        return [['full_name', 'asc']];
    }
}
