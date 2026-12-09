<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\Entities;

use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\MunicipalIcaRegime;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TaxValidity;
use Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects\TriState;

/**
 * Perfil de ICA del tercero en un municipio. No tenerlo NO significa «no aplica
 * ICA»: el dato queda sin determinar.
 */
final class MunicipalTaxProfile
{
    /**
     * @param  list<array{activityCode: string, description: ?string, isMain: bool}>  $activities
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $uuid,
        public readonly int $thirdPartyId,
        private int $cityId,
        private TriState $isIcaTaxpayer,
        private TriState $isIcaWithholdingAgent,
        private TriState $isIcaSelfWithholder,
        private ?string $registrationNumber,
        private ?MunicipalIcaRegime $regime,
        private TaxValidity $validity,
        private array $activities,
    ) {}

    public function cityId(): int
    {
        return $this->cityId;
    }

    public function isIcaTaxpayer(): TriState
    {
        return $this->isIcaTaxpayer;
    }

    public function isIcaWithholdingAgent(): TriState
    {
        return $this->isIcaWithholdingAgent;
    }

    public function isIcaSelfWithholder(): TriState
    {
        return $this->isIcaSelfWithholder;
    }

    public function registrationNumber(): ?string
    {
        return $this->registrationNumber;
    }

    public function regime(): ?MunicipalIcaRegime
    {
        return $this->regime;
    }

    public function validity(): TaxValidity
    {
        return $this->validity;
    }

    /** @return list<array{activityCode: string, description: ?string, isMain: bool}> */
    public function activities(): array
    {
        return $this->activities;
    }

    /** @param list<array{activityCode: string, description: ?string, isMain: bool}> $activities */
    public function change(
        int $cityId,
        TriState $isIcaTaxpayer,
        TriState $isIcaWithholdingAgent,
        TriState $isIcaSelfWithholder,
        ?string $registrationNumber,
        ?MunicipalIcaRegime $regime,
        TaxValidity $validity,
        array $activities,
    ): void {
        $this->cityId = $cityId;
        $this->isIcaTaxpayer = $isIcaTaxpayer;
        $this->isIcaWithholdingAgent = $isIcaWithholdingAgent;
        $this->isIcaSelfWithholder = $isIcaSelfWithholder;
        $this->registrationNumber = $registrationNumber;
        $this->regime = $regime;
        $this->validity = $validity;
        $this->activities = $activities;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'cityId' => $this->cityId,
            'isIcaTaxpayer' => $this->isIcaTaxpayer->value,
            'isIcaWithholdingAgent' => $this->isIcaWithholdingAgent->value,
            'isIcaSelfWithholder' => $this->isIcaSelfWithholder->value,
            'registrationNumber' => $this->registrationNumber,
            'regimeCode' => $this->regime?->value,
        ] + $this->validity->toArray() + ['activities' => $this->activities];
    }
}
