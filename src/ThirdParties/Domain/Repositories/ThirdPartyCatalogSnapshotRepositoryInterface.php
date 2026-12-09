<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;

interface ThirdPartyCatalogSnapshotRepositoryInterface
{
    /**
     * Los terceros vigentes (sin borrar, activos o no) con estos números de
     * identificación, con sus catálogos por código y por id. Los números que no
     * existen no aparecen.
     *
     * @param  list<string>  $identificationNumbers
     * @return array<string, ThirdPartyCatalogSnapshot> número => tercero
     */
    public function findByIdentificationNumbers(array $identificationNumbers): array;
}
