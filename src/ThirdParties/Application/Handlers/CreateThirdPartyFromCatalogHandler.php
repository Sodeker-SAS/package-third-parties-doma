<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartiesFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartyFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\CreateThirdPartyFromCatalogResult;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyBatchItemResult;
use Sodeker\ThirdParties\ThirdParties\Application\Services\AdaptLegacyThirdPartyPayloadService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FindThirdPartyByUuidService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * @deprecated Contrato anterior de POST third-parties/create (un solo tercero).
 * Solo lo usa FileMaker mientras migra a POST third-parties/store; dentro de DOMA
 * nadie lo usa.
 *
 * No tiene reglas propias: adapta el cuerpo anterior (AdaptLegacyThirdPartyPayloadService)
 * y lo crea con el mismo flujo de /store (CreateThirdPartiesFromCatalogHandler),
 * así que valida y guarda igual que cualquier tercero. Conserva la respuesta
 * anterior: el tercero creado, o un error si ya existe.
 */
final class CreateThirdPartyFromCatalogHandler
{
    public function __construct(
        private readonly AdaptLegacyThirdPartyPayloadService $adaptLegacyPayload,
        private readonly CreateThirdPartiesFromCatalogHandler $createThirdParties,
        private readonly ThirdPartyRepositoryInterface $thirdParties,
        private readonly FindThirdPartyByUuidService $findThirdPartyByUuidService,
    ) {}

    public function handle(CreateThirdPartyFromCatalogCommand $command): CreateThirdPartyFromCatalogResult
    {
        $adapted = $this->adaptLegacyPayload->adapt($command->thirdPartyInput);

        $result = $this->createThirdParties->handle(new CreateThirdPartiesFromCatalogCommand(
            [$adapted['payload']],
            $command->actorUuid,
            CreationSource::Api,
            atomic: true,
        ));

        $item = $result->items[0] ?? null;

        if ($item === null || $item->status === ThirdPartyBatchItemResult::INVALID) {
            $errors = $item !== null && $item->errors !== [] ? $item->errors : ['No se pudo crear el tercero.'];

            return new CreateThirdPartyFromCatalogResult(false, $errors, null, $adapted['notices']);
        }

        // Como antes: /create no reutiliza un tercero que ya existe.
        if ($item->status === ThirdPartyBatchItemResult::EXISTING) {
            return new CreateThirdPartyFromCatalogResult(
                false,
                ["El tercero ya existe con identificación: {$item->identificationNumber}"],
                null,
                $adapted['notices'],
            );
        }

        $created = $item->identificationNumber !== null
            ? $this->thirdParties->findByIdentificationNumber($item->identificationNumber)
            : null;
        $dto = $created !== null ? $this->findThirdPartyByUuidService->execute($created->uuid()) : null;

        return new CreateThirdPartyFromCatalogResult(true, [], $dto, $adapted['notices']);
    }
}
