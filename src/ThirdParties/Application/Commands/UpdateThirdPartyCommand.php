<?php

namespace Sodeker\ThirdParties\ThirdParties\Application\Commands;

use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;

final class UpdateThirdPartyCommand
{
    public function __construct(
        public string $uuid,
        // Nullables: en el flujo web solo se exigen si la configuración de los
        // tipos de tercero seleccionados lo pide.
        public ?int $identificationTypeId,
        public ?int $countryId,
        public ?int $regionId,
        public ?int $cityId,
        public ?int $issuanceCityId,
        public array $taxRegimeTypeId,
        public ?int $taxpayerTypeId,
        public ?string $vatResponsibility,
        public ?int $legislationTypeId,
        public ?string $identificationNumber,
        public ?string $dv,
        public ?string $firstName,
        public ?string $otherName,
        public ?string $firstLastName,
        public ?string $secondLastName,
        public ?string $fullName,
        public ?string $companyName,
        public string $searchName,
        public ?string $address,
        public ?string $phoneCode,
        public ?string $phoneNumber,
        public ?string $contactPhoneCode,
        public ?string $contactPhoneNumber,
        public string $status,
        public string $actorUuid,
        /**
         * Correos en formato de API ({ email_type, email }). `null` significa que el
         * cliente no envió correos y no deben tocarse; `[]` reconcilia a «sin correos».
         *
         * @var array<int, array{email_type?: string, email?: string}>|null
         */
        public ?array $emails = null,
        // Perfil tributario completo (formulario). Sin él, se guardan persona, IVA,
        // legislación y responsabilidades de arriba con vigencia desde hoy.
        public ?ThirdPartyTaxProfileInputDTO $taxProfile = null,
        // Permiso de contabilidad para la Configuración Avanzada del perfil.
        public bool $canEditAdvancedTaxProfile = false,
        // Extensiones (p. ej. `employees`): código del formulario → datos. Se guardan
        // solo las que aplican al tercero según `thirdPartyTypeIds`.
        public array $extensions = [],
        public array $thirdPartyTypeIds = [],
        // Id del usuario para las tablas de extensiones que lo guardan como entero.
        public ?int $actorUserId = null,
    ) {}
}
