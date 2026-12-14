<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\Attachments\Concerns\DiscardsStoredAttachments;
use Sodeker\Attachments\Contracts\AttachmentStoragePort;
use Sodeker\Attachments\Domain\ValueObjects\AttachmentOwner;
use Sodeker\Attachments\Domain\ValueObjects\StoredAttachment;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentDTO;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyAttachmentUrlService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyDocumentClassificationService;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InvalidThirdPartyAttachmentException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyAttachmentKind;
use Throwable;

/**
 * Guarda un adjunto del tercero con `sodeker/laravel-attachments`: valida el tipo
 * real del archivo y lo escribe por app y empresa, en
 * `{app}/{empresa}/third_parties/third_party/{tercero}/{documents|avatar|signature}/`,
 * en el destino que la empresa tenga para `third_parties.<carpeta>` (o el disco por
 * defecto).
 *
 * El archivo se escribe fuera de la transacción y la fila se registra dentro; si
 * la fila falla, el archivo se borra. Una foto o una firma nueva retira la anterior
 * en la misma transacción: el tercero tiene una sola de cada una.
 */
final class SaveThirdPartyAttachmentHandler
{
    use DiscardsStoredAttachments;

    private const OWNER_MODULE = 'third_parties';

    private const OWNER_ENTITY = 'third_party';

    public function __construct(
        private readonly ThirdPartyAttachmentRepositoryInterface $repo,
        private readonly AttachmentStoragePort $storage,
        private readonly ValidateThirdPartyDocumentClassificationService $classification,
        private readonly ResolveThirdPartyAttachmentUrlService $urls,
        private readonly string $currentApp,
        private readonly string $tenantConnection,
    ) {}

    public function handle(SaveThirdPartyAttachmentCommand $c): ThirdPartyAttachmentDTO
    {
        /** @var StoredAttachment|null $stored */
        $stored = null;

        try {
            $kind = ThirdPartyAttachmentKind::fromNullable($c->kind);
            $issuedAt = self::date($c->issuedAt);
            $expiresAt = self::date($c->expiresAt);
            $this->assertDocumentData($kind, $c, $issuedAt, $expiresAt);

            $stored = $this->storage->store($c->file, AttachmentOwner::for(
                self::OWNER_MODULE,
                self::OWNER_ENTITY,
                $c->thirdPartyId,
                $kind->storageScope(),
            ));

            $attachment = ThirdPartyAttachment::create(
                uuid: (string) Str::ulid(),
                thirdPartyId: $c->thirdPartyId,
                kind: $kind,
                formCode: $c->formCode,
                categoryCode: $c->categoryCode,
                typeCode: $c->typeCode,
                description: $c->description !== null && trim($c->description) !== '' ? trim($c->description) : null,
                name: $stored->originalName,
                url: $stored->key,
                storageLocation: (string) $stored->location,
                storageApp: $this->currentApp,
                size: round($stored->sizeBytes / 1048576, 2),
                extension: $stored->extension,
                issuedAt: $issuedAt,
                expiresAt: $expiresAt,
                isPrivate: $c->isPrivate,
                createdBy: $c->actorUuid,
            );

            $saved = DB::connection($this->tenantConnection)->transaction(function () use ($attachment, $kind, $c): ThirdPartyAttachment {
                if ($kind->isUnique()) {
                    $this->repo->retireActiveByKind($c->thirdPartyId, $kind);
                }

                return $this->repo->save($attachment);
            });
        } catch (Throwable $e) {
            if ($stored !== null) {
                $this->discardStoredAttachments($this->storage, [$stored]);
            }

            throw $e;
        } finally {
            $c->file->close();
        }

        return ThirdPartyAttachmentDTO::fromDomain($saved, $this->urls->execute($saved));
    }

    /** Un documento clasificado lleva un tipo del catálogo; el vencimiento no va antes de la expedición. */
    private function assertDocumentData(
        ThirdPartyAttachmentKind $kind,
        SaveThirdPartyAttachmentCommand $c,
        ?\DateTimeImmutable $issuedAt,
        ?\DateTimeImmutable $expiresAt,
    ): void {
        if ($kind->isUnique()) {
            return;
        }

        $classified = $c->formCode !== null || $c->categoryCode !== null || $c->typeCode !== null;
        if ($classified && ! $this->classification->isValid($c->formCode, $c->categoryCode, $c->typeCode)) {
            throw InvalidThirdPartyAttachmentException::unknownDocumentType();
        }

        if ($issuedAt !== null && $expiresAt !== null && $expiresAt < $issuedAt) {
            throw InvalidThirdPartyAttachmentException::expiresBeforeIssued();
        }
    }

    private static function date(?string $value): ?\DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return \DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10)) ?: null;
    }
}
