<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;

final readonly class ThirdPartyAttachmentDTO
{
    public function __construct(
        public ?int $id,
        public string $uuid,
        public int $thirdPartyId,
        public string $kind,
        public ?string $formCode,
        public ?string $categoryCode,
        public ?string $typeCode,
        public ?string $description,
        public string $name,
        public ?string $url,
        public float $size,
        public string $extension,
        public ?string $issuedAt,
        public ?string $expiresAt,
        public bool $isPrivate,
        public ?string $createdAt,
    ) {}

    /** `url` es la dirección para verlo, armada al leer (no se guarda). */
    public static function fromDomain(ThirdPartyAttachment $p, ?string $url): self
    {
        return new self(
            id: $p->id(),
            uuid: $p->uuid(),
            thirdPartyId: $p->thirdPartyId(),
            kind: $p->kind()->value,
            formCode: $p->formCode(),
            categoryCode: $p->categoryCode(),
            typeCode: $p->typeCode(),
            description: $p->description(),
            name: $p->name(),
            url: $url,
            size: $p->size(),
            extension: $p->extension(),
            issuedAt: $p->issuedAt()?->format('Y-m-d'),
            expiresAt: $p->expiresAt()?->format('Y-m-d'),
            isPrivate: $p->isPrivate(),
            createdAt: $p->createdAt()->format('Y-m-d H:i:s'),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'thirdPartyId' => $this->thirdPartyId,
            'kind' => $this->kind,
            'formCode' => $this->formCode,
            'categoryCode' => $this->categoryCode,
            'typeCode' => $this->typeCode,
            'description' => $this->description,
            'name' => $this->name,
            'url' => $this->url,
            'size' => $this->size,
            'extension' => $this->extension,
            'issuedAt' => $this->issuedAt,
            'expiresAt' => $this->expiresAt,
            'isPrivate' => $this->isPrivate,
            'createdAt' => $this->createdAt,
        ];
    }
}
