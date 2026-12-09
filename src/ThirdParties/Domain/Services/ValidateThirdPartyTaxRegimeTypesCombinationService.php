<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/**
 * Las responsabilidades elegidas no pueden incluir un par incompatible del
 * catálogo (`shd_tax_regime_type_incompatibilities`, DOMA-183). Las
 * compatibilidades son datos: nada se detecta por descripción.
 */
final class ValidateThirdPartyTaxRegimeTypesCombinationService
{
    /**
     * Resultado por combinación de regímenes ya evaluada en esta petición: en un
     * lote casi todos los terceros repiten la misma combinación.
     *
     * @var array<string, string|null>
     */
    private array $checked = [];

    public function __construct(
        private readonly SharedCatalogRepositoryInterface $catalogs,
    ) {}

    /**
     * @param  list<int>  $selectedTaxRegimeTypeIds
     */
    public function execute(array $selectedTaxRegimeTypeIds): ?string
    {
        $selected = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $selectedTaxRegimeTypeIds),
            static fn (int $id): bool => $id > 0
        )));

        if (count($selected) < 2) {
            return null;
        }

        sort($selected);
        $key = implode(',', $selected);

        if (! array_key_exists($key, $this->checked)) {
            $this->checked[$key] = $this->check($selected);
        }

        return $this->checked[$key];
    }

    /**
     * @param  list<int>  $selected
     */
    private function check(array $selected): ?string
    {
        foreach ($this->catalogs->taxRegimeTypeIncompatibilities() as [$left, $right]) {
            if (in_array($left, $selected, true) && in_array($right, $selected, true)) {
                $names = [];
                foreach ($this->catalogs->taxRegimeTypeDescriptions([$left, $right]) as $row) {
                    $names[] = '"'.$row['description'].'"';
                }

                return 'Las responsabilidades '.implode(' y ', $names).' no pueden estar vigentes a la vez.';
            }
        }

        return null;
    }
}
