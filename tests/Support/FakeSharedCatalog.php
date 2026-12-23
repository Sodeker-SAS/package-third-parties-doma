<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Tests\Support;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/**
 * Catálogos compartidos en memoria para las pruebas: cada catálogo es un mapa
 * código => id. Las responsabilidades solo con el código de la DIAN, `O-xx`,
 * igual que el repositorio real.
 */
final class FakeSharedCatalog implements SharedCatalogRepositoryInterface
{
    /**
     * @param  array<string, int>  $thirdPartyTypes
     * @param  array<string, int>  $identificationTypes
     * @param  array<string, int>  $countries
     * @param  array<string, int>  $regions
     * @param  array<string, int>  $cities
     * @param  array<string, array{id: int, description: string}>  $taxRegimeTypes
     * @param  array<string, int>  $taxpayerTypes
     * @param  array<string, int>  $emailTypes
     * @param  list<array{0: int, 1: int}>  $incompatibilities
     */
    public function __construct(
        private readonly array $thirdPartyTypes = [],
        private readonly array $identificationTypes = [],
        private readonly array $countries = [],
        private readonly array $regions = [],
        private readonly array $cities = [],
        private readonly array $taxRegimeTypes = [],
        private readonly array $taxpayerTypes = ['PN' => 1, 'PJ' => 2],
        private readonly array $emailTypes = [],
        private readonly array $incompatibilities = [],
        /** @var array<int, string> tipos inactivos: id => descripción */
        private readonly array $inactiveThirdPartyTypes = [],
    ) {}

    public function thirdPartyTypeIdByCode(string $code): ?int
    {
        return $this->thirdPartyTypes[$code] ?? null;
    }

    public function inactiveThirdPartyTypes(array $ids): array
    {
        return array_intersect_key($this->inactiveThirdPartyTypes, array_flip($ids));
    }

    public function identificationTypeIdByCode(string $code): ?int
    {
        return $this->identificationTypes[$code] ?? null;
    }

    public function identificationTypeCodes(): array
    {
        return array_flip($this->identificationTypes);
    }

    public function countryIdByCode(string $code): ?int
    {
        return $this->countries[$code] ?? null;
    }

    public function countryIdByName(string $name): ?int
    {
        return null;
    }

    public function regionIdByCode(string $code): ?int
    {
        return $this->regions[$code] ?? null;
    }

    public function regionIdByName(string $name): ?int
    {
        return null;
    }

    public function cityIdByCode(string $code): ?int
    {
        return $this->cities[$code] ?? null;
    }

    public function cityIdByNameOrCode(string $value): ?int
    {
        return $this->cities[$value] ?? null;
    }

    public function taxRegimeTypeIdByCode(string $code): ?int
    {
        // Como el repositorio real: solo el código de la DIAN, `O-xx`.
        return $this->taxRegimeTypes[strtoupper(trim($code))]['id'] ?? null;
    }

    public function taxRegimeTypeDescriptions(array $ids): array
    {
        return array_values(array_filter(
            $this->taxRegimeTypes,
            static fn (array $type): bool => in_array($type['id'], $ids, true),
        ));
    }

    public function taxpayerTypes(): array
    {
        $types = [];
        foreach ($this->taxpayerTypes as $code => $id) {
            $types[] = ['id' => $id, 'code' => $code, 'description' => $code];
        }

        return $types;
    }

    public function formCatalogs(): array
    {
        return [];
    }

    public function thirdPartyIdByUuid(string $uuid): ?int
    {
        return null;
    }

    public function taxRegimeTypeIncompatibilities(): array
    {
        return $this->incompatibilities;
    }

    public function emailTypeIdByCodeOrDescription(string $value): ?int
    {
        return $this->emailTypes[$value] ?? null;
    }

    public function emailTypesByIds(array $ids): array
    {
        return [];
    }
}
