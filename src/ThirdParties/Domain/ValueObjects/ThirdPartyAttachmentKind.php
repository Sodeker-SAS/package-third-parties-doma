<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects;

/**
 * Clase de adjunto del tercero. La foto y la firma son únicas: guardar una nueva
 * retira la anterior. Los documentos se clasifican con el catálogo del formulario.
 */
enum ThirdPartyAttachmentKind: string
{
    case Document = 'document';
    case Avatar = 'avatar';
    case Signature = 'signature';

    /** Foto y firma: una sola activa por tercero. */
    public function isUnique(): bool
    {
        return $this !== self::Document;
    }

    /**
     * Carpeta del adjunto dentro del tercero en el almacenamiento, y propósito con el
     * que se busca el destino de la empresa (`third_parties.documents`…).
     */
    public function storageScope(): string
    {
        return match ($this) {
            self::Document => 'documents',
            self::Avatar => 'avatar',
            self::Signature => 'signature',
        };
    }

    public static function fromNullable(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Document;
    }
}
