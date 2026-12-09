<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentDTO;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyAttachmentKind;

/**
 * Guarda un adjunto del tercero. Una foto o una firma nueva retira la anterior
 * (borrado lógico) en la misma transacción: el tercero tiene una sola de cada una.
 */
final class SaveThirdPartyAttachmentHandler
{
    public function __construct(private ThirdPartyAttachmentRepositoryInterface $repo) {}

    public function handle(SaveThirdPartyAttachmentCommand $c): ThirdPartyAttachmentDTO
    {
        $kind = ThirdPartyAttachmentKind::fromNullable($c->kind);

        $attachment = ThirdPartyAttachment::create(
            uuid: (string) Str::ulid(),
            thirdPartyId: $c->thirdPartyId,
            kind: $kind,
            formCode: $c->formCode,
            categoryCode: $c->categoryCode,
            typeCode: $c->typeCode,
            description: $c->description !== null && trim($c->description) !== '' ? trim($c->description) : null,
            name: $c->name,
            url: $c->url,
            size: $c->size,
            extension: $c->extension,
            issuedAt: self::date($c->issuedAt),
            expiresAt: self::date($c->expiresAt),
            isPrivate: $c->isPrivate,
            createdBy: $c->actorUuid,
        );

        $saved = DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'))
            ->transaction(function () use ($attachment, $kind, $c): ThirdPartyAttachment {
                if ($kind->isUnique()) {
                    $this->repo->retireActiveByKind($c->thirdPartyId, $kind);
                }

                return $this->repo->save($attachment);
            });

        return ThirdPartyAttachmentDTO::fromDomain($saved);
    }

    private static function date(?string $value): ?\DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return \DateTimeImmutable::createFromFormat('!Y-m-d', substr($value, 0, 10)) ?: null;
    }
}
