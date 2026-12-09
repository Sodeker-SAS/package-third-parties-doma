<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Illuminate\Support\Str;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

final class CreateThirdPartyService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repository,
        private SaveThirdPartyTypesLinksService $saveThirdPartyTypesLinksService,
        private SaveThirdPartyEmailsLinksService $saveThirdPartyEmailsLinksService,
        private ResolveApiThirdPartyEmailsService $resolveApiThirdPartyEmailsService,
        private SaveThirdPartyTaxProfileContract $taxProfiles,
    ) {}

    public function execute(array $data): ThirdParty
    {
        $changeHistory = [
            'events' => [
                [
                    'type' => 'create',
                    'initial_values' => [
                        'identification_type_id' => $data['identification_type_id'],
                        'country_id' => $data['country_id'],
                        'region_id' => $data['region_id'],
                        'city_id' => $data['city_id'],
                        'issuance_city_id' => $data['issuance_city_id'],
                        'tax_regime_type_id' => $data['tax_regime_type_id'],
                        'vat_responsibility' => $data['vat_responsibility'],
                        'taxpayer_type_id' => $data['taxpayer_type_id'],
                        'legislation_type_id' => $data['legislation_type_id'],
                        'identification_number' => $data['identification_number'],
                        'dv' => $data['dv'],
                        'first_name' => $data['first_name'],
                        'other_names' => $data['other_names'],
                        'first_last_name' => $data['first_last_name'],
                        'second_last_name' => $data['second_last_name'],
                        'full_name' => $data['full_name'],
                        'company_name' => $data['company_name'],
                        'search_name' => $data['search_name'],
                        'address' => $data['address'],
                        'phone_code' => $data['phone_code'],
                        'phone_number' => $data['phone_number'],
                        'emails' => $data['emails'] ?? [],
                        'contact_phone_code' => $data['contact_phone_code'],
                        'contact_phone_number' => $data['contact_phone_number'],
                        'status' => $data['status'],
                    ],
                ],
            ],
        ];
        $thirdParty = ThirdParty::create(
            id: null,
            uuid: (string) Str::ulid(),
            identificationTypeId: $data['identification_type_id'],
            cityId: $data['city_id'] ?? null,
            issuanceCityId: $data['issuance_city_id'] ?? null,
            countryId: $data['country_id'] ?? null,
            regionId: $data['region_id'] ?? null,
            taxRegimeTypeId: $data['tax_regime_type_id'] ?? null,
            vatResponsibility: $data['vat_responsibility'] ?? null,
            taxpayerTypeId: $data['taxpayer_type_id'] ?? null,
            legislationTypeId: $data['legislation_type_id'] ?? null,
            identificationNumber: $data['identification_number'],
            dv: $data['dv'] ?? null,
            firstName: $data['first_name'] ?? null,
            otherName: $data['other_names'] ?? null,
            firstLastName: $data['first_last_name'] ?? null,
            secondLastName: $data['second_last_name'] ?? null,
            fullName: $data['full_name'] ?? null,
            companyName: $data['company_name'] ?? null,
            searchName: $data['search_name'],
            address: $data['address'] ?? '',
            phoneCode: $data['phone_code'] ?? '',
            phoneNumber: $data['phone_number'] ?? '',
            contactPhoneCode: $data['contact_phone_code'] ?? null,
            contactPhoneNumber: $data['contact_phone_number'] ?? null,
            status: ThirdPartyStatus::from($data['status'] ?? '1'),
            changeHistory: $changeHistory,
            createdBy: $data['created_by'] ?? '1',
            creationSource: $data['creationSource'] ?? null,
        );
        $savedThirdParty = $this->repository->save($thirdParty);

        $actor = $data['created_by'] ?? '1';

        // Perfil tributario (DOMA-183): persona, IVA, legislación y responsabilidades vigentes desde hoy.
        $this->taxProfiles->save(
            (int) $savedThirdParty->id(),
            ThirdPartyTaxProfileInputDTO::basic(
                isset($data['taxpayer_type_id']) ? (int) $data['taxpayer_type_id'] : null,
                isset($data['vat_responsibility']) ? (string) $data['vat_responsibility'] : null,
                isset($data['legislation_type_id']) ? (int) $data['legislation_type_id'] : null,
                (array) ($data['tax_regime_type_id'] ?? []),
            ),
            (string) $actor,
        );

        $this->saveThirdPartyTypesLinksService->execute(
            $savedThirdParty->id(),
            $data['third_party_types'],
            $actor
        );

        $this->saveThirdPartyEmailsLinksService->execute(
            $savedThirdParty->id(),
            $this->resolveApiThirdPartyEmailsService->toLinks($data['emails'] ?? []),
            $actor
        );

        return $this->repository->findById((int) $savedThirdParty->id()) ?? $savedThirdParty;
    }
}
