<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InactiveThirdPartyTypeException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/**
 * Un tipo tercero inactivo no se asigna a un tercero que no lo tenía. El que ya lo
 * tiene lo conserva y sigue igual que cuando el tipo estaba activo: aparece en los
 * listados y buscadores de su tipo y guarda los formularios de ese tipo.
 */
final class ThirdPartyTypeAssignmentPolicy
{
    public function __construct(private readonly SharedCatalogRepositoryInterface $catalogs) {}

    /**
     * @param  list<int>  $typeIds  tipos que quedará teniendo el tercero
     * @param  list<int>  $currentTypeIds  tipos que ya tenía (vacío al crearlo)
     *
     * @throws InactiveThirdPartyTypeException
     */
    public function ensureAssignable(array $typeIds, array $currentTypeIds = []): void
    {
        $added = array_values(array_diff(
            array_map('intval', $typeIds),
            array_map('intval', $currentTypeIds),
        ));

        if ($added === []) {
            return;
        }

        $inactive = $this->catalogs->inactiveThirdPartyTypes($added);
        if ($inactive !== []) {
            throw InactiveThirdPartyTypeException::cannotAssign(array_values($inactive));
        }
    }
}
