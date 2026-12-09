<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\SaveThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyNotFoundException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyChangeHistory;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyUpdateValidation;

/**
 * Guarda los cambios ya validados de UN tercero
 * (ValidateThirdPartyUpdateFromCatalogService): sus campos, los tipos de
 * tercero y los correos que se agregan, y el evento del historial.
 *
 * Identificación, DV, estado y tipo de contribuyente se conservan siempre. Lo
 * tributario (responsabilidad IVA, legislación y responsabilidades) se guarda en el
 * perfil tributario: si cambia, queda una versión nueva vigente desde hoy. Si
 * cambia algún nombre se recalculan el nombre completo y el de búsqueda, con la
 * misma fórmula de la creación.
 *
 * No valida ni abre transacción: lo hace quien lo llama
 * (UpdateThirdPartiesFromCatalogHandler). No es `final` para poder sustituirlo
 * en las pruebas del lote.
 */
class ApplyThirdPartyUpdateService
{
    private const NAME_FIELDS = ['first_name', 'other_names', 'first_last_name', 'second_last_name', 'company_name'];

    /** Campos que viven en el perfil tributario (DOMA-183). */
    private const TAX_FIELDS = ['vat_responsibility', 'legislation_type_id', 'tax_regime_type_id'];

    public function __construct(
        private readonly ThirdPartyRepositoryInterface $thirdParties,
        private readonly SaveThirdPartyTypesLinksService $saveThirdPartyTypesLinksService,
        private readonly SaveThirdPartyEmailsLinksService $saveThirdPartyEmailsLinksService,
        private readonly SaveThirdPartyTaxProfileContract $taxProfiles,
    ) {}

    /**
     * @return string el nombre de búsqueda del tercero ya actualizado
     */
    public function execute(ThirdPartyCatalogSnapshot $current, ThirdPartyUpdateValidation $update, string $actorUuid): string
    {
        $thirdParty = $this->thirdParties->findByUuid($current->uuid);
        if ($thirdParty === null) {
            throw new ThirdPartyNotFoundException("Tercero: \nID: {$current->uuid} no encontrado");
        }

        $changes = $update->changes;
        $value = static fn (string $field, mixed $stored): mixed => array_key_exists($field, $changes) ? $changes[$field]['new'] : $stored;

        $firstName = $value('first_name', $thirdParty->firstName());
        $otherName = $value('other_names', $thirdParty->otherName());
        $firstLastName = $value('first_last_name', $thirdParty->firstLastName());
        $secondLastName = $value('second_last_name', $thirdParty->secondLastName());
        $companyName = $value('company_name', $thirdParty->companyName());

        $fullName = $thirdParty->fullName();
        $searchName = $thirdParty->searchName();
        if (array_intersect_key($changes, array_flip(self::NAME_FIELDS)) !== []) {
            $fullName = trim(implode(' ', array_filter([$firstName, $otherName, $firstLastName, $secondLastName, $companyName])));
            $number = (string) $thirdParty->identificationNumber();
            $searchName = $number !== '' && $fullName !== '' ? "{$number} - {$fullName}" : trim("{$number} {$fullName}");
        }

        $oldData = $this->historyData($thirdParty->countryId(), $thirdParty->regionId(), $thirdParty->cityId(), $thirdParty->issuanceCityId(), $thirdParty->taxRegimeTypeId(), $thirdParty->vatResponsibility(), $thirdParty->legislationTypeId(), $thirdParty->firstName(), $thirdParty->otherName(), $thirdParty->firstLastName(), $thirdParty->secondLastName(), $thirdParty->fullName(), $thirdParty->companyName(), $thirdParty->searchName(), $thirdParty->address(), $thirdParty->phoneCode(), $thirdParty->phoneNumber(), $thirdParty->contactPhoneCode(), $thirdParty->contactPhoneNumber());

        $newData = $this->historyData(
            $value('country_id', $thirdParty->countryId()),
            $value('region_id', $thirdParty->regionId()),
            $value('city_id', $thirdParty->cityId()),
            $value('issuance_city_id', $thirdParty->issuanceCityId()),
            $value('tax_regime_type_id', $thirdParty->taxRegimeTypeId()),
            $value('vat_responsibility', $thirdParty->vatResponsibility()),
            $value('legislation_type_id', $thirdParty->legislationTypeId()),
            $firstName,
            $otherName,
            $firstLastName,
            $secondLastName,
            $fullName,
            $companyName,
            $searchName,
            $value('address', $thirdParty->address()),
            $value('phone_code', $thirdParty->phoneCode()),
            $value('phone_number', $thirdParty->phoneNumber()),
            $value('contact_phone_code', $thirdParty->contactPhoneCode()),
            $value('contact_phone_number', $thirdParty->contactPhoneNumber()),
        );

        // Tipos y correos no son columnas del tercero, pero sus cambios también
        // quedan en el historial.
        foreach (['third_party_types' => 'thirdPartyTypesId', 'emails' => 'emails'] as $field => $historyKey) {
            if (isset($changes[$field])) {
                $oldData[$historyKey] = $changes[$field]['old'];
                $newData[$historyKey] = $changes[$field]['new'];
            }
        }

        $thirdParty->update(
            identificationTypeId: $thirdParty->identificationTypeId(),
            countryId: $newData['countryId'],
            regionId: $newData['regionId'],
            cityId: $newData['cityId'],
            issuanceCityId: $newData['issuanceCityId'],
            taxRegimeTypeId: $newData['taxRegimeTypeId'],
            taxpayerTypeId: $thirdParty->taxpayerTypeId(),
            vatResponsibility: $newData['vatResponsibility'],
            legislationTypeId: $newData['legislationTypeId'],
            identificationNumber: $thirdParty->identificationNumber(),
            dv: $thirdParty->dv(),
            firstName: $firstName,
            otherName: $otherName,
            firstLastName: $firstLastName,
            secondLastName: $secondLastName,
            fullName: $fullName,
            companyName: $companyName,
            searchName: $searchName,
            address: $newData['address'],
            phoneCode: $newData['phoneCode'],
            phoneNumber: $newData['phoneNumber'],
            contactPhoneCode: $newData['contactPhoneCode'],
            contactPhoneNumber: $newData['contactPhoneNumber'],
            status: $thirdParty->status(),
            changeHistory: ThirdPartyChangeHistory::update($oldData, $newData, $actorUuid),
            updatedBy: $actorUuid,
        );

        $this->thirdParties->update($thirdParty);

        if (array_intersect_key($changes, array_flip(self::TAX_FIELDS)) !== []) {
            $this->taxProfiles->save(
                $current->id,
                ThirdPartyTaxProfileInputDTO::basic(
                    $thirdParty->taxpayerTypeId(),
                    $newData['vatResponsibility'],
                    $newData['legislationTypeId'],
                    $newData['taxRegimeTypeId'],
                ),
                $actorUuid,
            );
        }

        if (isset($changes['third_party_types'])) {
            $added = array_values(array_diff($changes['third_party_types']['new'], $changes['third_party_types']['old']));
            $this->saveThirdPartyTypesLinksService->execute($current->id, $added, $actorUuid);
        }

        // ThirdPartyUpdateChanges deja los correos nuevos al final de la lista.
        if (isset($changes['emails'])) {
            $added = array_slice($changes['emails']['new'], count($changes['emails']['old']));
            $this->saveThirdPartyEmailsLinksService->add($current->id, $added, $actorUuid);
        }

        return $searchName;
    }

    /**
     * Campos del tercero en el formato del historial, en el mismo orden que la
     * edición (UpdateThirdPartyHandler).
     *
     * @param  list<int>  $taxRegimeTypeId
     * @return array<string, mixed>
     */
    private function historyData(
        ?int $countryId,
        ?int $regionId,
        ?int $cityId,
        ?int $issuanceCityId,
        ?array $taxRegimeTypeId,
        ?string $vatResponsibility,
        ?int $legislationTypeId,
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
    ): array {
        return [
            'countryId' => $countryId,
            'regionId' => $regionId,
            'cityId' => $cityId,
            'issuanceCityId' => $issuanceCityId,
            'taxRegimeTypeId' => $taxRegimeTypeId,
            'vatResponsibility' => $vatResponsibility,
            'legislationTypeId' => $legislationTypeId,
            'firstName' => $firstName,
            'otherName' => $otherName,
            'firstLastName' => $firstLastName,
            'secondLastName' => $secondLastName,
            'fullName' => $fullName,
            'companyName' => $companyName,
            'searchName' => $searchName,
            'address' => $address,
            'phoneCode' => $phoneCode,
            'phoneNumber' => $phoneNumber,
            'contactPhoneCode' => $contactPhoneCode,
            'contactPhoneNumber' => $contactPhoneNumber,
        ];
    }
}
