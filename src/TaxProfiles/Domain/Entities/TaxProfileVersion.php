<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Entities;

use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxProfileAttributes;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxValidity;

/**
 * Una versión del perfil tributario nacional del tercero: sus atributos durante
 * una vigencia. La vigente no tiene fecha final.
 */
final class TaxProfileVersion
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $uuid,
        public readonly int $thirdPartyId,
        private \DateTimeImmutable $validFrom,
        private ?\DateTimeImmutable $validTo,
        private TaxProfileAttributes $attributes,
    ) {}

    public static function open(string $uuid, int $thirdPartyId, \DateTimeImmutable $validFrom, TaxProfileAttributes $attributes): self
    {
        return new self(null, $uuid, $thirdPartyId, $validFrom, null, $attributes);
    }

    public function validFrom(): \DateTimeImmutable
    {
        return $this->validFrom;
    }

    public function validTo(): ?\DateTimeImmutable
    {
        return $this->validTo;
    }

    public function validity(): TaxValidity
    {
        return new TaxValidity($this->validFrom, $this->validTo);
    }

    public function attributes(): TaxProfileAttributes
    {
        return $this->attributes;
    }

    public function isCurrent(): bool
    {
        return $this->validTo === null;
    }

    public function appliesAt(\DateTimeImmutable $date): bool
    {
        return $this->validity()->contains($date);
    }

    /** Corrige los atributos de la versión sin abrir otra (mismo día de vigencia o solo datos del RUT). */
    public function correct(TaxProfileAttributes $attributes): void
    {
        $this->attributes = $attributes;
    }

    /** Cierra la versión el día anterior a la nueva vigencia. */
    public function closeBefore(\DateTimeImmutable $nextValidFrom): void
    {
        $this->validTo = $nextValidFrom->modify('-1 day');
    }
}
