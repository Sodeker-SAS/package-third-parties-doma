<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\LegislationType;

final class LegislationTypeDTO
{
    public function __construct(
        public ?int $id,
        public string $uuid,
        public string $description,
        public string $status,
        public ?string $code = null, public string $createdBy = '', public string $updatedBy = '', public ?string $createdAt = null, public ?string $updatedAt = null, public ?string $deletedAt = null,
    ) {}

    public static function fromDomain(LegislationType $p): self
    {
        return new self(
            id: $p->id(),
            uuid: $p->uuid(),
            description: $p->description(),
            status: $p->status()->value,
            code: $p->code(), createdBy: $p->createdBy(), updatedBy: $p->updatedBy(), createdAt: $p->createdAt()->format(\DateTimeInterface::ATOM), updatedAt: $p->updatedAt()->format(\DateTimeInterface::ATOM), deletedAt: $p->deletedAt()?->format(\DateTimeInterface::ATOM),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'description' => $this->description,
            'status' => $this->status,
        ];
    }

    public function toApiArray(): array
    {
        return ['id' => $this->id, 'uuid' => $this->uuid, 'code' => $this->code, 'description' => $this->description, 'status' => $this->status, 'created_by' => $this->createdBy, 'updated_by' => $this->updatedBy, 'created_at' => $this->createdAt, 'updated_at' => $this->updatedAt, 'deleted_at' => $this->deletedAt];
    }
}
