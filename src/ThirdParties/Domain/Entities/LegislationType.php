<?php

declare(strict_types=1); // Activa tipado estricto en PHP, obligando a que los tipos coincidan exactamente (por ejemplo, no convertir automáticamente un entero en string).

namespace Sodeker\ThirdParties\ThirdParties\Domain\Entities; // Define el espacio de nombres del módulo

use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\LegislationTypeStatus; // Importa el Value Object que representa el estado (Activo o Inactivo).

final class LegislationType // final significa que no puede heredarse.
{
    public function __construct(
        private ?int $id,
        private string $uuid,
        private ?string $code,
        private string $description,
        private LegislationTypeStatus $status,
        private string $createdBy,
        private string $updatedBy,
        private \DateTimeImmutable $createdAt,
        private \DateTimeImmutable $updatedAt,
        private ?\DateTimeImmutable $deletedAt = null,
    ) {}

    // Getters
    public function id(): ?int
    {
        return $this->id;
    }

    public function uuid(): string
    {
        return $this->uuid;
    }

    public function code(): ?string
    {
        return $this->code;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function status(): LegislationTypeStatus
    {
        return $this->status;
    }

    public function createdBy(): string
    {
        return $this->createdBy;
    }

    public function updatedBy(): string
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
