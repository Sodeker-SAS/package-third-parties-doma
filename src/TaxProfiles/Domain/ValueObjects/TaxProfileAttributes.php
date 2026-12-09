<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/**
 * Atributos nacionales del perfil tributario en una versión. Los del RUT los
 * captura el usuario operativo; los avanzados (declarante, residencia fiscal,
 * opción art. 383) solo contabilidad.
 */
final readonly class TaxProfileAttributes
{
    public function __construct(
        public ?int $taxpayerTypeId,
        public ?VatResponsibility $vatResponsibility,
        public ?int $legislationTypeId,
        public TriState $incomeTaxFiler,
        public TaxResidencyStatus $taxResidencyStatus,
        public ?int $taxResidenceCountryId,
        public TriState $article383Option,
        public ?string $rutFormNumber,
        public ?RutFormConcept $rutFormConcept,
        public ?\DateTimeImmutable $rutDocumentDate,
        public ?\DateTimeImmutable $rutGeneratedAt,
    ) {}

    public static function undetermined(): self
    {
        return new self(null, null, null, TriState::Undetermined, TaxResidencyStatus::Undetermined, null, TriState::Undetermined, null, null, null, null);
    }

    /** Los mismos atributos del RUT con los avanzados de otra versión (sin permiso para cambiarlos). */
    public function withAdvancedFrom(self $other): self
    {
        return new self(
            $this->taxpayerTypeId,
            $this->vatResponsibility,
            $this->legislationTypeId,
            $other->incomeTaxFiler,
            $other->taxResidencyStatus,
            $other->taxResidenceCountryId,
            $other->article383Option,
            $this->rutFormNumber,
            $this->rutFormConcept,
            $this->rutDocumentDate,
            $this->rutGeneratedAt,
        );
    }

    /**
     * Los atributos que definen la tributación cambiaron (abre una versión nueva).
     * Los datos del documento RUT solos no abren versión: se corrigen en la vigente.
     */
    public function differsInTaxTermsFrom(self $other): bool
    {
        return $this->taxpayerTypeId !== $other->taxpayerTypeId
            || $this->vatResponsibility !== $other->vatResponsibility
            || $this->legislationTypeId !== $other->legislationTypeId
            || $this->incomeTaxFiler !== $other->incomeTaxFiler
            || $this->taxResidencyStatus !== $other->taxResidencyStatus
            || $this->taxResidenceCountryId !== $other->taxResidenceCountryId
            || $this->article383Option !== $other->article383Option;
    }

    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'taxpayerTypeId' => $this->taxpayerTypeId,
            'vatResponsibility' => $this->vatResponsibility?->value,
            'legislationTypeId' => $this->legislationTypeId,
            'incomeTaxFiler' => $this->incomeTaxFiler->value,
            'taxResidencyStatus' => $this->taxResidencyStatus->value,
            'taxResidenceCountryId' => $this->taxResidenceCountryId,
            'article383Option' => $this->article383Option->value,
            'rutFormNumber' => $this->rutFormNumber,
            'rutFormConcept' => $this->rutFormConcept?->value,
            'rutDocumentDate' => $this->rutDocumentDate?->format('Y-m-d'),
            'rutGeneratedAt' => $this->rutGeneratedAt?->format('Y-m-d'),
        ];
    }
}
