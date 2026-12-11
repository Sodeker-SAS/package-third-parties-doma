<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Sodeker\Attachments\Concerns\TranslatesAttachmentErrors;
use Sodeker\Attachments\Domain\Exceptions\AttachmentException;
use Sodeker\Attachments\Infrastructure\Http\UploadedFileAttachmentFactory;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Contracts\DeleteThirdPartyAttachmentContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyAttachmentContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\InvalidThirdPartyAttachmentException;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\SaveThirdPartyAttachmentRequest;

/**
 * Sube y quita adjuntos del tercero (foto, firma y documentos). Cada app monta las
 * rutas con su pila y su permiso: Suite en Terceros y las apps hijas en el módulo
 * que maneja al tercero (p. ej. Empleados en Iris). Un módulo con pantalla propia
 * puede montar este mismo controlador o usar los contratos.
 */
final class ThirdPartyAttachmentController extends Controller
{
    use TranslatesAttachmentErrors;

    public function store(
        int $thirdPartyId,
        SaveThirdPartyAttachmentRequest $request,
        UploadedFileAttachmentFactory $binaries,
        SaveThirdPartyAttachmentContract $attachments,
    ): JsonResponse {
        try {
            $dto = $attachments->execute(new SaveThirdPartyAttachmentCommand(
                thirdPartyId: $thirdPartyId,
                file: $binaries->fromUploadedFile($request->file('file')),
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
        } catch (AttachmentException $e) {
            return response()->json([
                'success' => false,
                'message' => $this->attachmentFailureMessage($e, 'third_party_attachments.store_failed'),
            ], $e->isCallerFault() ? 422 : 500);
        } catch (InvalidThirdPartyAttachmentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => $dto->toArray()], 201);
    }

    public function destroy(int $thirdPartyId, string $attachmentUuid, DeleteThirdPartyAttachmentContract $attachments): JsonResponse
    {
        $attachments->execute($thirdPartyId, $attachmentUuid);

        return response()->json(['success' => true, 'message' => 'Adjunto eliminado correctamente']);
    }
}
