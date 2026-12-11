<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentCollectionDTO;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyAttachmentDTO;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyAttachmentUrlService;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAttachmentRepositoryInterface;

/** Adjuntos vigentes del tercero, cada uno con la dirección para verlo. */
final class GetThirdPartyAttachmentsByThirdPartyIdHandler
{
    public function __construct(
        private readonly ThirdPartyAttachmentRepositoryInterface $repo,
        private readonly ResolveThirdPartyAttachmentUrlService $urls,
    ) {}

    public function handle(int $thirdPartyId): ThirdPartyAttachmentCollectionDTO
    {
        $result = $this->repo->findAttachmentsByThirdPartyId($thirdPartyId);

        $items = array_map(
            fn (ThirdPartyAttachment $attachment): ThirdPartyAttachmentDTO => ThirdPartyAttachmentDTO::fromDomain($attachment, $this->urls->execute($attachment)),
            $result['data'],
        );

        return new ThirdPartyAttachmentCollectionDTO(items: $items, total: $result['total'], page: 1, perPage: 15);
    }
}
