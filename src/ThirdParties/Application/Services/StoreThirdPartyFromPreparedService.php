<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Crea UN tercero a partir de datos ya validados y resueltos a ids
 * (PrepareThirdPartyFromCatalogService): el tercero, sus tipos y sus correos.
 *
 * No valida ni abre transacción: lo hace quien lo llama
 * (CreateThirdPartiesFromCatalogHandler). Así lo reutilizan la API por lotes y,
 * más adelante, la importación desde Excel.
 *
 * No es `final` para poder sustituirlo en las pruebas del lote.
 */
class StoreThirdPartyFromPreparedService
{
    public function __construct(
        private readonly CreateThirdPartyHandler $createThirdPartyHandler,
        private readonly SaveThirdPartyTypesLinksService $saveThirdPartyTypesLinksService,
        private readonly SaveThirdPartyEmailsLinksService $saveThirdPartyEmailsLinksService,
    ) {}

    /**
     * @param  array<string, mixed>  $data  datos preparados del tercero
     * @return array{id: int, search_name: string}
     */
    public function execute(array $data, string $actorUuid, CreationSource $creationSource): array
    {
        // Los campos que la configuración de los tipos de tercero no exige pueden
        // llegar vacíos: se guardan como NULL (nunca 0 ni '', que romperían las
        // llaves foráneas y el índice único de identification_number).
        $dto = $this->createThirdPartyHandler->handle(new CreateThirdPartyCommand(
            identificationTypeId: $this->toNullableInt($data['identification_type_id'] ?? null),
            countryId: $this->toNullableInt($data['country_id'] ?? null),
            regionId: $this->toNullableInt($data['region_id'] ?? null),
            cityId: $this->toNullableInt($data['city_id'] ?? null),
            issuanceCityId: $this->toNullableInt($data['issuance_city_id'] ?? null),
            taxRegimeTypeId: $data['tax_regime_type_id'] ?? [],
            taxpayerTypeId: $this->toNullableInt($data['taxpayer_type_id'] ?? null),
            vatResponsibility: $this->toNullableString($data['vat_responsibility'] ?? null),
            legislationTypeId: $this->toNullableInt($data['legislation_type_id'] ?? null),
            identificationNumber: $this->toNullableString($data['identification_number'] ?? null),
            dv: $data['dv'] ?? null,
            firstName: $data['first_name'] ?? null,
            otherName: $data['other_names'] ?? null,
            firstLastName: $data['first_last_name'] ?? null,
            secondLastName: $data['second_last_name'] ?? null,
            fullName: $data['full_name'] ?? null,
            companyName: $data['company_name'] ?? null,
            searchName: (string) ($data['search_name'] ?? ''),
            address: $this->toNullableString($data['address'] ?? null),
            phoneCode: (string) ($data['phone_code'] ?? ''),
            phoneNumber: $this->toNullableString($data['phone_number'] ?? null),
            contactPhoneCode: $data['contact_phone_code'] ?? null,
            contactPhoneNumber: $data['contact_phone_number'] ?? null,
            status: (string) ($data['status'] ?? '1'),
            actorUuid: $actorUuid,
            creationSource: $creationSource,
        ));

        $thirdPartyTypesId = array_map('intval', $data['third_party_types'] ?? []);
        $this->saveThirdPartyTypesLinksService->execute((int) $dto->id, $thirdPartyTypesId, $actorUuid);

        $this->saveThirdPartyEmailsLinksService->execute(
            (int) $dto->id,
            is_array($data['emails'] ?? null) ? $data['emails'] : [],
            $actorUuid,
        );

        return ['id' => (int) $dto->id, 'search_name' => (string) $dto->searchName];
    }

    private function toNullableInt(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function toNullableString(mixed $value): ?string
    {
        $value = $value === null ? '' : trim((string) $value);

        return $value === '' ? null : $value;
    }
}
