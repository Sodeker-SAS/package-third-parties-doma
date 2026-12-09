<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Entities;

use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxActivityType;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxValidity;

/** Actividad económica (CIIU) del tercero, con su inicio y, si terminó, su fin. */
final class TaxActivity
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $uuid,
        public readonly int $thirdPartyId,
        private string $ciiuCode,
        private TaxActivityType $type,
        private TaxValidity $validity,
    ) {}

    public function ciiuCode(): string
    {
        return $this->ciiuCode;
    }

    public function type(): TaxActivityType
    {
        return $this->type;
    }

    public function validity(): TaxValidity
    {
        return $this->validity;
    }

    public function change(string $ciiuCode, TaxActivityType $type, TaxValidity $validity): void
    {
        $this->ciiuCode = $ciiuCode;
        $this->type = $type;
        $this->validity = $validity;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'ciiuCode' => $this->ciiuCode,
            'activityType' => $this->type->value,
            'startDate' => $this->validity->from?->format('Y-m-d'),
            'endDate' => $this->validity->to?->format('Y-m-d'),
        ];
    }
}
