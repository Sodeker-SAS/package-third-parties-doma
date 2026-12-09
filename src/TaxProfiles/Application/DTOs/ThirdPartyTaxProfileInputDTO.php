<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\DTOs;

/**
 * Perfil tributario que llega de un formulario o de la API para guardarse.
 *
 * Las listas en null no se tocan. `responsibilities` trae las filas con su
 * vigencia (formulario); `responsibilityIds`, solo los ids vigentes (API e
 * importación): las que salen se cierran y las nuevas se abren desde
 * `effectiveDate`. El bloque avanzado (declarante, residencia, art. 383,
 * condiciones y perfiles municipales) solo se aplica con `includesAdvanced`.
 */
final readonly class ThirdPartyTaxProfileInputDTO
{
    /**
     * @param  list<array<string, mixed>>|null  $responsibilities
     * @param  list<int>|null  $responsibilityIds
     * @param  list<array<string, mixed>>|null  $activities
     * @param  list<array<string, mixed>>|null  $qualifications
     * @param  list<array<string, mixed>>|null  $municipalProfiles
     */
    public function __construct(
        public ?string $effectiveDate,
        public ?int $taxpayerTypeId,
        public ?string $vatResponsibility,
        public ?int $legislationTypeId,
        public ?string $rutFormNumber = null,
        public ?string $rutFormConcept = null,
        public ?string $rutDocumentDate = null,
        public ?string $rutGeneratedAt = null,
        public ?array $responsibilities = null,
        public ?array $responsibilityIds = null,
        public ?array $activities = null,
        public bool $includesAdvanced = false,
        public ?string $incomeTaxFiler = null,
        public ?string $taxResidencyStatus = null,
        public ?int $taxResidenceCountryId = null,
        public ?string $article383Option = null,
        public ?array $qualifications = null,
        public ?array $municipalProfiles = null,
        public bool $keepRutDocument = false,
    ) {}

    /** Solo lo que traen la API y la importación: persona, IVA, legislación y responsabilidades vigentes. */
    public static function basic(?int $taxpayerTypeId, ?string $vatResponsibility, ?int $legislationTypeId, ?array $responsibilityIds, ?string $effectiveDate = null): self
    {
        return new self(
            effectiveDate: $effectiveDate,
            taxpayerTypeId: $taxpayerTypeId !== null && $taxpayerTypeId > 0 ? $taxpayerTypeId : null,
            vatResponsibility: in_array((string) $vatResponsibility, ['1', '2'], true) ? (string) $vatResponsibility : null,
            legislationTypeId: $legislationTypeId !== null && $legislationTypeId > 0 ? $legislationTypeId : null,
            responsibilityIds: $responsibilityIds === null ? null : array_values(array_map('intval', $responsibilityIds)),
            keepRutDocument: true,
        );
    }

    /**
     * Desde el formulario: el objeto `taxProfile` (camelCase) con persona, IVA y
     * legislación en la raíz del tercero.
     *
     * @param  array<string, mixed>  $profile
     */
    public static function fromForm(array $profile, ?int $taxpayerTypeId, mixed $vatResponsibility, ?int $legislationTypeId): self
    {
        $int = static fn (mixed $value): ?int => $value === null || $value === '' || (int) $value === 0 ? null : (int) $value;
        $string = static fn (mixed $value): ?string => $value === null || trim((string) $value) === '' ? null : trim((string) $value);
        $list = static fn (mixed $value): ?array => is_array($value) ? array_values(array_filter($value, 'is_array')) : null;

        return new self(
            effectiveDate: $string($profile['effectiveDate'] ?? null),
            taxpayerTypeId: $taxpayerTypeId,
            vatResponsibility: in_array((string) $vatResponsibility, ['1', '2'], true) ? (string) $vatResponsibility : null,
            legislationTypeId: $legislationTypeId,
            rutFormNumber: $string($profile['rutFormNumber'] ?? null),
            rutFormConcept: $string($profile['rutFormConcept'] ?? null),
            rutDocumentDate: $string($profile['rutDocumentDate'] ?? null),
            rutGeneratedAt: $string($profile['rutGeneratedAt'] ?? null),
            responsibilities: $list($profile['responsibilities'] ?? null),
            activities: $list($profile['activities'] ?? null),
            includesAdvanced: (bool) ($profile['includesAdvanced'] ?? false),
            incomeTaxFiler: $string($profile['incomeTaxFiler'] ?? null),
            taxResidencyStatus: $string($profile['taxResidencyStatus'] ?? null),
            taxResidenceCountryId: $int($profile['taxResidenceCountryId'] ?? null),
            article383Option: $string($profile['article383Option'] ?? null),
            qualifications: $list($profile['qualifications'] ?? null),
            municipalProfiles: $list($profile['municipalProfiles'] ?? null),
        );
    }
}
