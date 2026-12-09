<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Entities;

use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxQualification;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxValidity;

/** Condición especial del tercero con su soporte legal y su vigencia. */
final class TaxQualificationEntry
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $uuid,
        public readonly int $thirdPartyId,
        private TaxQualification $qualification,
        private ?string $legalBasis,
        private TaxValidity $validity,
        private ?string $observations,
    ) {}

    public function qualification(): TaxQualification
    {
        return $this->qualification;
    }

    public function legalBasis(): ?string
    {
        return $this->legalBasis;
    }

    public function validity(): TaxValidity
    {
        return $this->validity;
    }

    public function observations(): ?string
    {
        return $this->observations;
    }

    public function change(TaxQualification $qualification, ?string $legalBasis, TaxValidity $validity, ?string $observations): void
    {
        $this->qualification = $qualification;
        $this->legalBasis = $legalBasis;
        $this->validity = $validity;
        $this->observations = $observations;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'qualificationCode' => $this->qualification->value,
            'category' => $this->qualification->category(),
            'legalBasis' => $this->legalBasis,
        ] + $this->validity->toArray() + ['observations' => $this->observations];
    }
}
