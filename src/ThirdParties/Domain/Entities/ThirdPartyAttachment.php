<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Entities;

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyAttachmentKind;

/**
 * Adjunto del tercero base: foto, firma o documento. Un documento puede llevar la
 * clasificación del catálogo del formulario que lo pide (formulario, categoría y
 * tipo) y su vigencia (expedición y vencimiento).
 */
final class ThirdPartyAttachment
{
    public function __construct(
        private ?int $id,
        private string $uuid,
        private int $thirdPartyId,
        private ThirdPartyAttachmentKind $kind,
        private ?string $formCode,
        private ?string $categoryCode,
        private ?string $typeCode,
        private ?string $description,
        private string $name,
        private string $url,
        private ?string $storageLocation,
        private float $size,
        private string $extension,
        private ?\DateTimeImmutable $issuedAt,
        private ?\DateTimeImmutable $expiresAt,
        private bool $isPrivate,
        private ?string $createdBy,
        private ?string $updatedBy,
        private \DateTimeImmutable $createdAt,
        private \DateTimeImmutable $updatedAt,
        private ?\DateTimeImmutable $deletedAt = null,
    ) {}

    public static function create(
        string $uuid,
        int $thirdPartyId,
        ThirdPartyAttachmentKind $kind,
        ?string $formCode,
        ?string $categoryCode,
        ?string $typeCode,
        ?string $description,
        string $name,
        string $url,
        float $size,
        string $extension,
        ?\DateTimeImmutable $issuedAt,
        ?\DateTimeImmutable $expiresAt,
        bool $isPrivate,
        ?string $createdBy,
    ): self {
        // La foto y la firma no llevan clasificación ni vigencia.
        if ($kind->isUnique()) {
            $formCode = $categoryCode = $typeCode = null;
            $issuedAt = $expiresAt = null;
        }

        return new self(
            id: null,
            uuid: $uuid,
            thirdPartyId: $thirdPartyId,
            kind: $kind,
            formCode: $formCode,
            categoryCode: $categoryCode,
            typeCode: $typeCode,
            description: $description,
            name: $name,
            url: $url,
            storageLocation: null,
            size: $size,
            extension: $extension,
            issuedAt: $issuedAt,
            expiresAt: $expiresAt,
            isPrivate: $isPrivate,
            createdBy: $createdBy,
            updatedBy: $createdBy,
            createdAt: new \DateTimeImmutable,
            updatedAt: new \DateTimeImmutable,
        );
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function uuid(): string
    {
        return $this->uuid;
    }

    public function thirdPartyId(): int
    {
        return $this->thirdPartyId;
    }

    public function kind(): ThirdPartyAttachmentKind
    {
        return $this->kind;
    }

    public function formCode(): ?string
    {
        return $this->formCode;
    }

    public function categoryCode(): ?string
    {
        return $this->categoryCode;
    }

    public function typeCode(): ?string
    {
        return $this->typeCode;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    /** Destino del archivo cuando lo guardó otra app con su disco; null si `url` es pública. */
    public function storageLocation(): ?string
    {
        return $this->storageLocation;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function url(): string
    {
        return $this->url;
    }

    public function size(): float
    {
        return $this->size;
    }

    public function extension(): string
    {
        return $this->extension;
    }

    public function issuedAt(): ?\DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function expiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    /** Vencido a la fecha dada (sin vencimiento, nunca vence). */
    public function isExpiredAt(\DateTimeImmutable $date): bool
    {
        return $this->expiresAt !== null && $this->expiresAt < $date;
    }

    public function isPrivate(): bool
    {
        return $this->isPrivate;
    }

    public function createdBy(): ?string
    {
        return $this->createdBy;
    }

    public function updatedBy(): ?string
    {
        return $this->updatedBy;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function deletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }
}
