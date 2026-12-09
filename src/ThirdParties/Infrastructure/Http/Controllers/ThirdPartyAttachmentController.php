<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\DeleteThirdPartyAttachmentHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\SaveThirdPartyAttachmentHandler;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\SaveThirdPartyAttachmentRequest;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Storage\ThirdPartyAttachmentFileStorage;

/**
 * Sube y quita adjuntos del tercero (foto, firma y documentos). Cada app monta las
 * rutas con su pila y su permiso: Suite en Terceros y las apps hijas en el módulo
 * que maneja al tercero (p. ej. Empleados en Iris).
 */
final class ThirdPartyAttachmentController extends Controller
{
    public function store(
        int $thirdPartyId,
        SaveThirdPartyAttachmentRequest $request,
        ThirdPartyAttachmentFileStorage $storage,
        SaveThirdPartyAttachmentHandler $handler,
    ): JsonResponse {
        $file = $storage->store($request->file('file'), $thirdPartyId);

        $dto = $handler->handle(new SaveThirdPartyAttachmentCommand(
            thirdPartyId: $thirdPartyId,
            name: $file->name,
            url: $file->url,
            size: $file->sizeMb,
            extension: $file->extension,
            actorUuid: (string) $request->user()->uuid,
            kind: (string) $request->input('kind'),
            formCode: $request->input('form_code'),
            categoryCode: $request->input('category_code'),
            typeCode: $request->input('type_code'),
            description: $request->input('description'),
            issuedAt: $request->input('issued_at'),
            expiresAt: $request->input('expires_at'),
            isPrivate: $request->boolean('is_private'),
        ));

        return response()->json(['success' => true, 'data' => $dto->toArray()], 201);
    }

    public function destroy(int $thirdPartyId, string $attachmentUuid, DeleteThirdPartyAttachmentHandler $handler): JsonResponse
    {
        $handler->handle(new DeleteThirdPartyAttachmentCommand(uuid: $attachmentUuid, thirdPartyId: $thirdPartyId));

        return response()->json(['success' => true, 'message' => 'Adjunto eliminado correctamente']);
    }
}
