<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyExtensionsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

final class CreateThirdPartyHandler
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repo,
        private SaveThirdPartyTaxProfileContract $taxProfiles,
        private SaveThirdPartyExtensionsContract $extensions,
    ) {}

    public function handle(CreateThirdPartyCommand $c): ThirdPartyDTO
    {
        $uuid = (string) Str::ulid();
        // Generar historial de cambios para el evento 'create'
        $createdHistory = [
            'events' => [
                [
                    'type' => 'create',
                    'initial_values' => [
                        'identification_type_id' => $c->identificationTypeId,
                        'country_id' => $c->countryId,
                        'region_id' => $c->regionId,
                        'city_id' => $c->cityId,
                        'issuance_city_id' => $c->issuanceCityId,
                        'tax_regime_type_id' => $c->taxRegimeTypeId,
                        'taxpayer_type_id' => $c->taxpayerTypeId,
                        'vat_responsibility' => $c->vatResponsibility,
                        'legislation_type_id' => $c->legislationTypeId,
                        'identification_number' => $c->identificationNumber,
                        'dv' => $c->dv,
                        'first_name' => $c->firstName,
                        'other_names' => $c->otherName,
                        'first_last_name' => $c->firstLastName,
                        'second_last_name' => $c->secondLastName,
                        'full_name' => $c->fullName,
                        'company_name' => $c->companyName,
                        'search_name' => $c->searchName,
                        'address' => $c->address,
                        'phone_code' => $c->phoneCode,
                        'phone_number' => $c->phoneNumber,
                        'contact_phone_code' => $c->contactPhoneCode,
                        'contact_phone_number' => $c->contactPhoneNumber,
                        'status' => $c->status,
                        'actor_id' => $c->actorUuid,
                    ],
                ],
            ],
        ];

        $thirdParty = ThirdParty::create(
            id: null,
            uuid: $uuid,
            identificationTypeId: $c->identificationTypeId,
            countryId: $c->countryId,
            regionId: $c->regionId,
            cityId: $c->cityId,
            issuanceCityId: $c->issuanceCityId,
            taxRegimeTypeId: $c->taxRegimeTypeId,
            taxpayerTypeId: $c->taxpayerTypeId,
            vatResponsibility: $c->vatResponsibility,
            legislationTypeId: $c->legislationTypeId,
            identificationNumber: $c->identificationNumber,
            dv: $c->dv,
            firstName: $c->firstName,
            otherName: $c->otherName,
            firstLastName: $c->firstLastName,
            secondLastName: $c->secondLastName,
            fullName: $c->fullName,
            companyName: $c->companyName,
            searchName: $c->searchName,
            address: $c->address,
            phoneCode: $c->phoneCode,
            phoneNumber: $c->phoneNumber,
            contactPhoneCode: $c->contactPhoneCode,
            contactPhoneNumber: $c->contactPhoneNumber,
            status: ThirdPartyStatus::from($c->status),
            changeHistory: $createdHistory,
            createdBy: $c->actorUuid,
            creationSource: $c->creationSource,
        );

        // El tercero y su perfil tributario se guardan juntos.
        $saved = DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'))
            ->transaction(function () use ($thirdParty, $c) {
                $saved = $this->repo->save($thirdParty);
                $this->taxProfiles->save(
                    (int) $saved->id(),
                    $c->taxProfile ?? ThirdPartyTaxProfileInputDTO::basic($c->taxpayerTypeId, $c->vatResponsibility, $c->legislationTypeId, $c->taxRegimeTypeId),
                    $c->actorUuid,
                    $c->canEditAdvancedTaxProfile,
                );
                $this->extensions->save((int) $saved->id(), $c->thirdPartyTypeIds, $c->extensions, $c->actorUuid, $c->actorUserId);

                return $this->repo->findById((int) $saved->id()) ?? $saved;
            });

        return ThirdPartyDTO::fromDomain($saved);
    }
}
