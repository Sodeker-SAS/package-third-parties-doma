<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Application\DTOs;

/**
 * Perfil tributario de un tercero vigente a una fecha, para el motor de reglas.
 * `missing` lista los atributos decisivos sin determinar: la operación debe pedir
 * revisión. No asigna tarifas, retenciones ni cuentas.
 */
final readonly class TaxProfileAtDateDTO
{
    /**
     * @param  array<string, mixed>|null  $attributes
     * @param  list<array{code: string, description: string, category: ?string}>  $responsibilities
     * @param  list<array<string, mixed>>  $activities
     * @param  list<array<string, mixed>>  $qualifications
     * @param  list<array<string, mixed>>  $municipalProfiles
     * @param  list<string>  $missing
     */
    public function __construct(
        public int $thirdPartyId,
        public string $date,
        public ?array $attributes,
        public array $responsibilities,
        public array $activities,
        public array $qualifications,
        public array $municipalProfiles,
        public array $missing,
    ) {}

    public function hasResponsibility(string $code): bool
    {
        $normalized = strtoupper(preg_replace('/^0-/', 'O-', $code) ?? $code);

        return in_array($normalized, array_column($this->responsibilities, 'code'), true);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'thirdPartyId' => $this->thirdPartyId,
            'date' => $this->date,
            'attributes' => $this->attributes,
            'responsibilities' => $this->responsibilities,
            'activities' => $this->activities,
            'qualifications' => $this->qualifications,
            'municipalProfiles' => $this->municipalProfiles,
            'missing' => $this->missing,
        ];
    }
}
