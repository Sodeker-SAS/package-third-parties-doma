<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveApiThirdPartyEmailsService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyEmailsLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyEditPolicyService;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyExtensionsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyNotFoundException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyChangeHistory;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

final class UpdateThirdPartyHandler
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repo,
        private ThirdPartyEditPolicyService $thirdPartyEditPolicyService,
        private ResolveApiThirdPartyEmailsService $resolveApiThirdPartyEmailsService,
        private SaveThirdPartyEmailsLinksService $saveThirdPartyEmailsLinksService,
        private SaveThirdPartyTaxProfileContract $taxProfiles,
        private SaveThirdPartyExtensionsContract $extensions,
    ) {}

    public function handle(UpdateThirdPartyCommand $c): ThirdPartyDTO
    {
        $thirdParty = $this->repo->findByUuid($c->uuid); // Estado del tercero que se va a actualizar
        if (! $thirdParty) {
            throw new ThirdPartyNotFoundException("Tercero: \nID: {$c->uuid} no encontrado");
        }

        // Verificamos si el tercero tiene referencias en tablas del sistema de contabilidad (service)
        // Para bloquear la edición del número y tipo de identificación
        // Retorna true si se tiene referencias que bloquean la edición, false si no se tienen referencias que bloquean la edición
        $canEditIdentificationData = $this->thirdPartyEditPolicyService->canEditIdentification($thirdParty->id());

        if (! $canEditIdentificationData) {
            // No actualizar con lo que viene en el command, mantener los valores actuales del tercero en los campos protegidos
            $c->identificationTypeId = $thirdParty->identificationTypeId();
            $c->identificationNumber = $thirdParty->identificationNumber();
            $c->dv = $thirdParty->dv();
        }

        // dd($thirdParty, $c); // DESCOMENTAR PARA COMPARAR LOS VALORES NUEVOS CON LOS ANTIGUOS

        // Generar historial de cambios para el evento type: 'update'
        // Solo guardamos en el historial el campo con el valor anterior y el valor nuevo, CADA CAMPO ACTUALIZADO SI NO CAMBIÓ NO SE GUARDA EN EL HISTORIAL
        $oldData = [
            'identificationTypeId' => $thirdParty->identificationTypeId(),
            'countryId' => $thirdParty->countryId(),
            'regionId' => $thirdParty->regionId(),
            'cityId' => $thirdParty->cityId(),
            'issuanceCityId' => $thirdParty->issuanceCityId(),
            'taxRegimeTypeId' => $thirdParty->taxRegimeTypeId(),
            'taxpayerTypeId' => $thirdParty->taxpayerTypeId(),
            'vatResponsibility' => $thirdParty->vatResponsibility(),
            'legislationTypeId' => $thirdParty->legislationTypeId(),
            'identificationNumber' => $thirdParty->identificationNumber(),
            'dv' => $thirdParty->dv(),
            'firstName' => $thirdParty->firstName(),
            'otherName' => $thirdParty->otherName(),
            'firstLastName' => $thirdParty->firstLastName(),
            'secondLastName' => $thirdParty->secondLastName(),
            'fullName' => $thirdParty->fullName(),
            'companyName' => $thirdParty->companyName(),
            'searchName' => $thirdParty->searchName(),
            'address' => $thirdParty->address(),
            'phoneCode' => $thirdParty->phoneCode(),
            'phoneNumber' => $thirdParty->phoneNumber(),
            'contactPhoneCode' => $thirdParty->contactPhoneCode(),
            'contactPhoneNumber' => $thirdParty->contactPhoneNumber(),
            'status' => $thirdParty->status()->value,
        ];

        $newData = [
            'identificationTypeId' => $c->identificationTypeId,
            'countryId' => $c->countryId,
            'regionId' => $c->regionId,
            'cityId' => $c->cityId,
            'issuanceCityId' => $c->issuanceCityId,
            'taxRegimeTypeId' => $c->taxRegimeTypeId,
            'vatResponsibility' => $c->vatResponsibility,
            'taxpayerTypeId' => $c->taxpayerTypeId,
            'legislationTypeId' => $c->legislationTypeId,
            'identificationNumber' => $c->identificationNumber,
            'dv' => $c->dv,
            'firstName' => $c->firstName,
            'otherName' => $c->otherName,
            'firstLastName' => $c->firstLastName,
            'secondLastName' => $c->secondLastName,
            'fullName' => $c->fullName,
            'companyName' => $c->companyName,
            'searchName' => $c->searchName,
            'address' => $c->address,
            'phoneCode' => $c->phoneCode,
            'phoneNumber' => $c->phoneNumber,
            'contactPhoneCode' => $c->contactPhoneCode,
            'contactPhoneNumber' => $c->contactPhoneNumber,
            'status' => $c->status,
        ];

        $changeHistory = ThirdPartyChangeHistory::update($oldData, $newData, $c->actorUuid);

        $thirdParty->update(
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
            changeHistory: $changeHistory,
            updatedBy: $c->actorUuid,
        );

        DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'))->transaction(function () use ($thirdParty, $c): void {
            $this->repo->update($thirdParty);
            $this->taxProfiles->save(
                (int) $thirdParty->id(),
                $c->taxProfile ?? ThirdPartyTaxProfileInputDTO::basic($c->taxpayerTypeId, $c->vatResponsibility, $c->legislationTypeId, $c->taxRegimeTypeId),
                $c->actorUuid,
                $c->canEditAdvancedTaxProfile,
            );
            $this->extensions->save((int) $thirdParty->id(), $c->thirdPartyTypeIds, $c->extensions, $c->actorUuid, $c->actorUserId);
        });

        // Reconcilia los correos del tercero solo cuando el cliente los envió.
        // `null` => no se tocan; `[]` => se dejan sin correos; con datos => se
        // agregan/eliminan links según el nuevo conjunto (mismo servicio que la creación).
        if ($c->emails !== null) {
            $this->saveThirdPartyEmailsLinksService->execute(
                $thirdParty->id(),
                $this->resolveApiThirdPartyEmailsService->toLinks($c->emails),
                $c->actorUuid,
            );
        }

        return ThirdPartyDTO::fromDomain($thirdParty);
    }
}
