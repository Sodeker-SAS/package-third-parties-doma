<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\DTOs;

/**
 * Perfil tributario de un tercero para el formulario y la ficha: la versión
 * vigente, el historial de versiones, las responsabilidades, actividades,
 * condiciones y perfiles municipales, y la bitácora reciente.
 */
final readonly class ThirdPartyTaxProfileDTO
{
    /**
     * @param  array<string, mixed>|null  $current
     * @param  list<array<string, mixed>>  $versions
     * @param  list<array<string, mixed>>  $responsibilities
     * @param  list<array<string, mixed>>  $activities
     * @param  list<array<string, mixed>>  $qualifications
     * @param  list<array<string, mixed>>  $municipalProfiles
     * @param  list<array<string, mixed>>  $auditLog
     */
    public function __construct(
        public int $thirdPartyId,
        public ?array $current,
        public array $versions,
        public array $responsibilities,
        public array $activities,
        public array $qualifications,
        public array $municipalProfiles,
        public array $auditLog,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'thirdPartyId' => $this->thirdPartyId,
            'current' => $this->current,
            'versions' => $this->versions,
            'responsibilities' => $this->responsibilities,
            'activities' => $this->activities,
            'qualifications' => $this->qualifications,
            'municipalProfiles' => $this->municipalProfiles,
            'auditLog' => $this->auditLog,
        ];
    }

    /**
     * Estado del bloque `taxProfile` del formulario (sin persona, IVA ni
     * legislación, que viajan en la raíz del tercero).
     *
     * @return array<string, mixed>
     */
    public function toFormState(): array
    {
        $current = $this->current ?? [];

        return [
            'effectiveDate' => null,
            'currentValidFrom' => $current['validFrom'] ?? null,
            'rutFormNumber' => $current['rutFormNumber'] ?? '',
            'rutFormConcept' => $current['rutFormConcept'] ?? '',
            'rutDocumentDate' => $current['rutDocumentDate'] ?? '',
            'rutGeneratedAt' => $current['rutGeneratedAt'] ?? '',
            'incomeTaxFiler' => $current['incomeTaxFiler'] ?? 'undetermined',
            'taxResidencyStatus' => $current['taxResidencyStatus'] ?? 'undetermined',
            'taxResidenceCountryId' => $current['taxResidenceCountryId'] ?? '',
            'article383Option' => $current['article383Option'] ?? 'undetermined',
            'responsibilities' => $this->responsibilities,
            'activities' => $this->activities,
            'qualifications' => $this->qualifications,
            'municipalProfiles' => $this->municipalProfiles,
            'includesAdvanced' => false,
        ];
    }
}
