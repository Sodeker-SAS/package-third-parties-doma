<?php

declare(strict_types=1); // Activa tipado estricto en PHP, obligando a que los tipos coincidan exactamente (por ejemplo, no convertir automáticamente un entero en string).

namespace Sodeker\ThirdParties\ThirdParties\Domain\Entities; // Define el espacio de nombres del módulo

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource; // Importa el Value Object que representa el estado (Activo o Inactivo).
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

final class ThirdParty // final significa que no puede heredarse.
{
    public function __construct(
        private ?int $id,
        private string $uuid,
        // Nullables: el flujo web solo los exige si la configuración de los tipos
        // de tercero seleccionados lo pide (columnas req_* de shd_third_party_types).
        private ?int $identificationTypeId,
        private ?int $countryId,
        private ?int $regionId,
        private ?int $cityId,
        private ?int $issuanceCityId,
        private array $taxRegimeTypeId,
        private ?int $taxpayerTypeId,
        private ?string $vatResponsibility,
        private ?int $legislationTypeId,
        private ?string $identificationNumber,
        private ?string $dv,
        private ?string $firstName,
        private ?string $otherName,
        private ?string $firstLastName,
        private ?string $secondLastName,
        private ?string $fullName,
        private ?string $companyName,
        private string $searchName,
        private ?string $address,
        private ?string $phoneCode,
        private ?string $phoneNumber,
        private ?string $contactPhoneCode,
        private ?string $contactPhoneNumber,
        private ThirdPartyStatus $status,
        private string $createdBy,
        private string $updatedBy,
        private \DateTimeImmutable $createdAt,
        private \DateTimeImmutable $updatedAt,
        private ?\DateTimeImmutable $deletedAt = null,
        private ?array $changeHistory = null,

        // nulos porque solo son para mostrar, no crear o actualizar (si se ponen entre parámetros obligatorios laravel ignora su opcionalidad, es decir los pide obligatoriamente)
        private ?array $thirdPartyTypesId = [],
        private ?string $legislationType = null,
        private ?string $country = null,
        private ?string $region = null,
        private ?string $city = null,
        private ?string $issuanceCity = null,
        // private ?string $thirdPartyType = null, // No se usa
        private ?string $taxpayerType = null,
        private ?string $taxRegimeType = null,
        private ?string $identificationType = null,
        private ?string $thirdPartyTypes = null,
        private ?CreationSource $creationSource = null,
    ) {}

    // Fábrica estática de creación "segura" - Permite crear un ThirdParty de forma “segura” y controlada
    public static function create(
        ?int $id,
        string $uuid,
        ?int $identificationTypeId,
        ?int $countryId,
        ?int $regionId,
        ?int $cityId,
        ?int $issuanceCityId,
        ?array $taxRegimeTypeId,
        ?int $taxpayerTypeId,
        ?string $vatResponsibility,
        ?int $legislationTypeId,
        ?string $identificationNumber,
        ?string $dv,
        ?string $firstName,
        ?string $otherName,
        ?string $firstLastName,
        ?string $secondLastName,
        ?string $fullName,
        ?string $companyName,
        string $searchName,
        ?string $address,
        ?string $phoneCode,
        ?string $phoneNumber,
        ?string $contactPhoneCode,
        ?string $contactPhoneNumber,
        ThirdPartyStatus $status,
        array $changeHistory,
        string $createdBy,
        ?CreationSource $creationSource = null,
    ): self {
        return new self(
            id: $id,
            uuid: $uuid,
            identificationTypeId: $identificationTypeId,
            countryId: $countryId,
            regionId: $regionId,
            cityId: $cityId,
            issuanceCityId: $issuanceCityId,
            taxRegimeTypeId: $taxRegimeTypeId,
            taxpayerTypeId: $taxpayerTypeId,
            vatResponsibility: $vatResponsibility,
            legislationTypeId: $legislationTypeId,
            identificationNumber: $identificationNumber,
            dv: $dv,
            firstName: $firstName,
            otherName: $otherName,
            firstLastName: $firstLastName,
            secondLastName: $secondLastName,
            fullName: $fullName,
            companyName: $companyName,
            searchName: $searchName,
            address: $address,
            phoneCode: $phoneCode,
            phoneNumber: $phoneNumber,
            contactPhoneCode: $contactPhoneCode,
            contactPhoneNumber: $contactPhoneNumber,
            status: $status,
            changeHistory: $changeHistory,
            createdBy: $createdBy,
            updatedBy: $createdBy,
            createdAt: new \DateTimeImmutable,
            updatedAt: new \DateTimeImmutable,
            creationSource: $creationSource,
        );
    }

    public function update(
        ?int $identificationTypeId,
        ?int $countryId,
        ?int $regionId,
        ?int $cityId,
        ?int $issuanceCityId,
        ?array $taxRegimeTypeId,
        ?int $taxpayerTypeId,
        ?string $vatResponsibility,
        ?int $legislationTypeId,
        ?string $identificationNumber,
        ?string $dv,
        ?string $firstName,
        ?string $otherName,
        ?string $firstLastName,
        ?string $secondLastName,
        ?string $fullName,
        ?string $companyName,
        string $searchName,
        ?string $address,
        ?string $phoneCode,
        ?string $phoneNumber,
        ?string $contactPhoneCode,
        ?string $contactPhoneNumber,
        ThirdPartyStatus $status,
        array $changeHistory,
        string $updatedBy,
    ): void {
        $this->identificationTypeId = $identificationTypeId;
        $this->countryId = $countryId;
        $this->regionId = $regionId;
        $this->cityId = $cityId;
        $this->issuanceCityId = $issuanceCityId;
        $this->taxRegimeTypeId = $taxRegimeTypeId;
        $this->taxpayerTypeId = $taxpayerTypeId;
        $this->vatResponsibility = $vatResponsibility;
        $this->legislationTypeId = $legislationTypeId;
        $this->identificationNumber = $identificationNumber;
        $this->dv = $dv;
        $this->firstName = $firstName;
        $this->otherName = $otherName;
        $this->firstLastName = $firstLastName;
        $this->secondLastName = $secondLastName;
        $this->fullName = $fullName;
        $this->companyName = $companyName;
        $this->searchName = $searchName;
        $this->address = $address;
        $this->phoneCode = $phoneCode;
        $this->phoneNumber = $phoneNumber;
        $this->contactPhoneCode = $contactPhoneCode;
        $this->contactPhoneNumber = $contactPhoneNumber;
        $this->status = $status;
        $this->changeHistory = $changeHistory;
        $this->updatedBy = $updatedBy;
        $this->updatedAt = new \DateTimeImmutable;
    }

    // Getters
    public function id(): ?int
    {
        return $this->id;
    }

    public function uuid(): string
    {
        return $this->uuid;
    }

    public function identificationTypeId(): ?int
    {
        return $this->identificationTypeId;
    }

    public function countryId(): ?int
    {
        return $this->countryId;
    }

    public function regionId(): ?int
    {
        return $this->regionId;
    }

    public function cityId(): ?int
    {
        return $this->cityId;
    }

    public function issuanceCityId(): ?int
    {
        return $this->issuanceCityId;
    }

    public function taxRegimeTypeId(): ?array
    {
        return $this->taxRegimeTypeId;
    }

    public function taxpayerTypeId(): ?int
    {
        return $this->taxpayerTypeId;
    }

    public function vatResponsibility(): ?string
    {
        return $this->vatResponsibility;
    }

    public function legislationTypeId(): ?int
    {
        return $this->legislationTypeId;
    }

    public function identificationNumber(): ?string
    {
        return $this->identificationNumber;
    }

    public function dv(): ?string
    {
        return $this->dv;
    }

    public function firstName(): ?string
    {
        return $this->firstName;
    }

    public function otherName(): ?string
    {
        return $this->otherName;
    }

    public function firstLastName(): ?string
    {
        return $this->firstLastName;
    }

    public function secondLastName(): ?string
    {
        return $this->secondLastName;
    }

    public function fullName(): ?string
    {
        return $this->fullName;
    }

    public function companyName(): ?string
    {
        return $this->companyName;
    }

    public function searchName(): string
    {
        return $this->searchName;
    }

    public function address(): ?string
    {
        return $this->address;
    }

    public function phoneCode(): ?string
    {
        return $this->phoneCode;
    }

    public function phoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function contactPhoneCode(): ?string
    {
        return $this->contactPhoneCode;
    }

    public function contactPhoneNumber(): ?string
    {
        return $this->contactPhoneNumber;
    }

    public function status(): ThirdPartyStatus
    {
        return $this->status;
    }

    public function changeHistory(): ?array
    {
        return $this->changeHistory;
    }

    public function country(): ?string
    {
        return $this->country;
    }

    public function region(): ?string
    {
        return $this->region;
    }

    public function city(): ?string
    {
        return $this->city;
    }

    public function issuanceCity(): ?string
    {
        return $this->issuanceCity;
    }

    public function identificationType(): ?string
    {
        return $this->identificationType;
    }

    public function taxRegimeType(): ?string
    {
        return $this->taxRegimeType;
    }

    public function taxpayerType(): ?string
    {
        return $this->taxpayerType;
    }

    public function legislationType(): ?string
    {
        return $this->legislationType;
    }

    public function createdBy(): string
    {
        return $this->createdBy;
    }

    public function updatedBy(): string
    {
        return $this->updatedBy;
    }

    public function thirdPartyTypes(): ?string
    {
        return $this->thirdPartyTypes;
    }

    public function thirdPartyTypesId(): ?array
    {
        return $this->thirdPartyTypesId;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function deletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function creationSource(): ?CreationSource
    {
        return $this->creationSource;
    }
}
