<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Entities;

final class ThirdPartyTypesLink
{
    public function __construct(
        private ?int $id,
        private string $uuid,
        private int $thirdPartyId,
        private int $thirdPartyTypeId,
        private ?string $createdBy,
        private ?string $updatedBy,
        private \DateTimeImmutable $createdAt,
        private \DateTimeImmutable $updatedAt,
        private ?\DateTimeImmutable $deletedAt = null,
    ) {}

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

    public function thirdPartyTypeId(): int
    {
        return $this->thirdPartyTypeId;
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
