<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/**
 * Catálogos compartidos que usa el tercero (base tenant, tablas `shd_*`): los
 * lee el paquete directo para funcionar igual en Suite y en cualquier app hija.
 * Todo lo que llega por código o nombre se resuelve aquí.
 */
interface SharedCatalogRepositoryInterface
{
    public function thirdPartyTypeIdByCode(string $code): ?int;

    /**
     * De los tipos tercero dados, los inactivos: un tipo inactivo no se asigna a un
     * tercero que no lo tenía.
     *
     * @param  list<int>  $ids
     * @return array<int, string> id => descripción
     */
    public function inactiveThirdPartyTypes(array $ids): array;

    public function identificationTypeIdByCode(string $code): ?int;

    /** @return array<int, string> id => código DIAN de cada tipo de identificación */
    public function identificationTypeCodes(): array;

    public function countryIdByCode(string $code): ?int;

    public function countryIdByName(string $name): ?int;

    public function regionIdByCode(string $code): ?int;

    public function regionIdByName(string $name): ?int;

    public function cityIdByCode(string $code): ?int;

    /** Por nombre o, si no, por código (así lo resuelve Ciudades). */
    public function cityIdByNameOrCode(string $value): ?int;

    public function taxRegimeTypeIdByCode(string $code): ?int;

    /**
     * @param  list<int>  $ids
     * @return list<array{id: int, description: string}>
     */
    public function taxRegimeTypeDescriptions(array $ids): array;

    /** @return list<array{id: int, code: string, description: string}> */
    public function taxpayerTypes(): array;

    /**
     * Catálogos del formulario del tercero: `countries`, `regions`, `cities`,
     * `identificationTypes`, `taxpayerTypes`, `taxRegimeTypes`, `legislationTypes`
     * y `emailTypes`, activos y sin el «sin asignar» (código 00).
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function formCatalogs(): array;

    /** Id de un tercero por su uuid. */
    public function thirdPartyIdByUuid(string $uuid): ?int;

    /** @return list<array{0: int, 1: int}> pares de responsabilidades incompatibles (DOMA-183) */
    public function taxRegimeTypeIncompatibilities(): array;

    /** Tipo de correo por código y, si no, por descripción (sin distinguir mayúsculas). */
    public function emailTypeIdByCodeOrDescription(string $value): ?int;

    /**
     * @param  list<int>  $ids
     * @return list<array<string, mixed>> filas en camelCase
     */
    public function emailTypesByIds(array $ids): array;
}
