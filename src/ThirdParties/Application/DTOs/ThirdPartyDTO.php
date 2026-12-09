<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;

final class ThirdPartyDTO
{
    public function __construct(
        public ?int $id,
        public string $uuid,
        public ?int $identificationTypeId,
        public ?int $countryId,
        public ?int $regionId,
        public ?int $cityId,
        public ?int $issuanceCityId,
        public ?array $taxRegimeTypeId,
        public ?int $taxpayerTypeId,
        public ?string $vatResponsibility,
        public ?int $legislationTypeId,
        public ?array $thirdPartyTypesId,
        public ?string $identificationNumber,
        public ?string $dv,
        public ?string $firstName,
        public ?string $otherName,
        public ?string $firstLastName,
        public ?string $secondLastName,
        public ?string $companyName,
        public ?string $fullName,
        public string $searchName,
        public ?string $address,
        public ?string $phoneCode,
        public ?string $phoneNumber,
        public ?string $contactPhoneCode,
        public ?string $contactPhoneNumber,
        public string $status,
        public ?string $country,
        public ?string $region,
        public ?string $city,
        public ?string $issuanceCity,
        public ?string $taxpayerType,
        public ?string $taxRegimeType,
        public ?string $legislationType,
        public ?string $identificationType,
        public ?string $thirdPartyTypes,
        public ?array $changeHistory,
        public string $createdBy,
        public string $updatedBy,
        public string $createdAt,
        public string $updatedAt,
    ) {}

    public static function fromDomain(ThirdParty $p): self
    {
        return new self(
            id: $p->id(),
            uuid: $p->uuid(),
            identificationTypeId: $p->identificationTypeId(),
            countryId: $p->countryId(),
            regionId: $p->regionId(),
            cityId: $p->cityId(),
            issuanceCityId: $p->issuanceCityId(),
            taxRegimeTypeId: $p->taxRegimeTypeId(),
            legislationTypeId: $p->legislationTypeId(),
            thirdPartyTypesId: $p->thirdPartyTypesId(),
            taxpayerTypeId: $p->taxpayerTypeId(),
            vatResponsibility: $p->vatResponsibility(),
            identificationNumber: $p->identificationNumber(),
            dv: $p->dv(),
            firstName: $p->firstName(),
            otherName: $p->otherName(),
            firstLastName: $p->firstLastName(),
            secondLastName: $p->secondLastName(),
            fullName: $p->fullName(),
            companyName: $p->companyName(),
            searchName: $p->searchName(),
            address: $p->address(),
            phoneCode: $p->phoneCode(),
            phoneNumber: $p->phoneNumber(),
            contactPhoneCode: $p->contactPhoneCode(),
            contactPhoneNumber: $p->contactPhoneNumber(),
            status: $p->status()->value,
            country: $p->country(),
            region: $p->region(),
            city: $p->city(),
            issuanceCity: $p->issuanceCity(),
            taxpayerType: $p->taxpayerType(),
            taxRegimeType: $p->taxRegimeType(),
            identificationType: $p->identificationType(),
            legislationType: $p->legislationType(),
            thirdPartyTypes: $p->thirdPartyTypes(),
            changeHistory: $p->changeHistory(),
            createdBy: $p->createdBy(),
            updatedBy: $p->updatedBy(),
            createdAt: $p->createdAt()->format(\DateTimeInterface::ATOM),
            updatedAt: $p->updatedAt()->format(\DateTimeInterface::ATOM),
        );
    }

    public function toArrayIndex(): array
    { // toArray para los datos que se quieren listar terceros en el Index (tabla principal)
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'searchName' => $this->searchName,
            'fullName' => $this->fullName,
            'status' => $this->status,
        ];
    }

    /** @deprecated Respuesta de POST third-parties/create; se retira junto con ese endpoint. */
    public function toArrayForCatalogApi(): array
    {
        return [
            'identification_number' => $this->identificationNumber,
            'dv' => $this->dv,
            'identification_type' => $this->identificationType,
            'full_name' => $this->fullName,
            'company_name' => $this->companyName,
            'first_name' => $this->firstName,
            'other_names' => $this->otherName,
            'first_last_name' => $this->firstLastName,
            'second_last_name' => $this->secondLastName,
            'country' => $this->country,
            'region' => $this->region,
            'city' => $this->city,
            'issuance_city' => $this->issuanceCity,
            'third_party_types' => $this->thirdPartyTypes,
            'tax_regime_type' => $this->taxRegimeType,
            'taxpayer_type' => $this->taxpayerType,
            'legislation_type' => $this->legislationType,
            'vat_responsibility' => $this->vatResponsibility,
            'address' => $this->address,
            'phone_code' => $this->phoneCode,
            'phone_number' => $this->phoneNumber,
            'contact_phone_code' => $this->contactPhoneCode,
            'contact_phone_number' => $this->contactPhoneNumber,
            'status' => $this->status,
        ];
    }

    public function toArray(): array
    { // toArray para los Editar o Mostrar datos de los terceros
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'identificationTypeId' => $this->identificationTypeId,
            'countryId' => $this->countryId,
            'regionId' => $this->regionId,
            'cityId' => $this->cityId,
            'issuanceCityId' => $this->issuanceCityId,
            'taxRegimeTypeId' => $this->taxRegimeTypeId,
            'taxpayerTypeId' => $this->taxpayerTypeId,
            'vatResponsibility' => $this->vatResponsibility,
            'legislationTypeId' => $this->legislationTypeId,
            'thirdPartyTypesId' => $this->thirdPartyTypesId,
            'identificationNumber' => $this->identificationNumber,
            'dv' => $this->dv,
            'firstName' => $this->firstName,
            'otherName' => $this->otherName,
            'firstLastName' => $this->firstLastName,
            'secondLastName' => $this->secondLastName,
            'fullName' => $this->fullName,
            'companyName' => $this->companyName,
            'searchName' => $this->searchName,
            'address' => $this->address,
            'phoneCode' => $this->phoneCode,
            'phoneNumber' => $this->phoneNumber,
            'contactPhoneCode' => $this->contactPhoneCode,
            'contactPhoneNumber' => $this->contactPhoneNumber,
            'status' => $this->status,
            'country' => $this->country,
            'region' => $this->region,
            'city' => $this->city,
            'issuanceCity' => $this->issuanceCity,
            'taxpayerType' => $this->taxpayerType,
            'taxRegimeType' => $this->taxRegimeType,
            'identificationType' => $this->identificationType,
            'legislationType' => $this->legislationType,
            'thirdPartyTypes' => $this->thirdPartyTypes,
            'changeHistory' => $this->changeHistory,
            'createdBy' => $this->createdBy,
            'updatedBy' => $this->updatedBy,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }
}
