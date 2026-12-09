<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Entities;

use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxResponsibilitySource;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxValidity;

/** Responsabilidad del RUT del tercero con su vigencia. */
final class TaxResponsibility
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $uuid,
        public readonly int $thirdPartyId,
        private int $taxRegimeTypeId,
        private TaxValidity $validity,
        private TaxResponsibilitySource $source,
        private ?string $observations,
    ) {}

    public function taxRegimeTypeId(): int
    {
        return $this->taxRegimeTypeId;
    }

    public function validity(): TaxValidity
    {
        return $this->validity;
    }

    public function source(): TaxResponsibilitySource
    {
        return $this->source;
    }

    public function observations(): ?string
    {
        return $this->observations;
    }

    public function change(int $taxRegimeTypeId, TaxValidity $validity, TaxResponsibilitySource $source, ?string $observations): void
    {
        $this->taxRegimeTypeId = $taxRegimeTypeId;
        $this->validity = $validity;
        $this->source = $source;
        $this->observations = $observations;
    }

    /** Termina la responsabilidad el día anterior a `$date`. */
    public function endBefore(\DateTimeImmutable $date): void
    {
        $this->validity = $this->validity->closedOn($date->modify('-1 day'));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['taxRegimeTypeId' => $this->taxRegimeTypeId] + $this->validity->toArray() + [
            'source' => $this->source->value,
            'observations' => $this->observations,
        ];
    }
}
