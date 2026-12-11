<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\LegislationTypeRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

final class ResolveThirdPartyCatalogCodesService
{
    /**
     * Códigos ya resueltos en esta petición. Al validar o crear un lote de
     * terceros, cada código distinto se busca una sola vez en lugar de una por
     * tercero (un lote de 300 terceros del mismo país consultaba 300 veces el país).
     *
     * @var array<string, int|null>
     */
    private array $resolved = [];

    public function __construct(
        private readonly SharedCatalogRepositoryInterface $catalogs,
        private readonly LegislationTypeRepositoryInterface $legislationTypeRepository,
    ) {}

    public function resolveThirdPartyTypeId(string $code): ?int
    {
        return $this->remember('thirdPartyType', $code, fn (): ?int => $this->catalogs->thirdPartyTypeIdByCode($code));
    }

    /** Solo por código DIAN, como en SAT: la descripción no se acepta. */
    public function resolveIdentificationTypeId(string $code): ?int
    {
        return $this->remember('identificationType', $code, fn (): ?int => $this->catalogs->identificationTypeIdByCode($code));
    }

    public function resolveCountryId(string $codeOrName): ?int
    {
        return $this->remember('country', $codeOrName, fn (): ?int => $this->catalogs->countryIdByCode($codeOrName)
            ?? $this->catalogs->countryIdByName($codeOrName));
    }

    public function resolveRegionId(string $codeOrName): ?int
    {
        return $this->remember('region', $codeOrName, fn (): ?int => $this->catalogs->regionIdByCode($codeOrName)
            ?? $this->catalogs->regionIdByName($codeOrName));
    }

    public function resolveCityId(string $codeOrName): ?int
    {
        return $this->remember('city', $codeOrName, fn (): ?int => $this->catalogs->cityIdByCode($codeOrName)
            ?? $this->catalogs->cityIdByNameOrCode($codeOrName));
    }

    public function resolveLegislationTypeId(string $codeOrName): ?int
    {
        return $this->remember('legislationType', $codeOrName, fn (): ?int => $this->legislationTypeRepository->findByNameOrCode($codeOrName)?->id());
    }

    /** Solo el código de la DIAN, `O-xx` (DOMA-183); `0-xx` no existe en el catálogo. */
    public function resolveTaxRegimeTypeId(string $code): ?int
    {
        return $this->remember('taxRegimeType', $code, fn (): ?int => $this->catalogs->taxRegimeTypeIdByCode($code));
    }

    /** Id del tipo de contribuyente (persona) por su código: `PN` o `PJ`. */
    public function resolveTaxpayerTypeIdByCode(string $code): ?int
    {
        return $this->remember('taxpayerType', strtoupper($code), function () use ($code): ?int {
            foreach ($this->catalogs->taxpayerTypes() as $type) {
                if (strtoupper((string) ($type['code'] ?? '')) === strtoupper($code)) {
                    return (int) $type['id'];
                }
            }

            return null;
        });
    }

    /** @param  callable(): (int|null)  $resolve */
    private function remember(string $catalog, string $value, callable $resolve): ?int
    {
        $key = $catalog.'|'.$value;
        if (! array_key_exists($key, $this->resolved)) {
            $this->resolved[$key] = $resolve();
        }

        return $this->resolved[$key];
    }
}
