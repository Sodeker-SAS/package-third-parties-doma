<?php

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartyFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartyFromCatalogHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\DeleteThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\UpdateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\CreateThirdPartyService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FindThirdPartyByIdentificationService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FindThirdPartyByUuidService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\PaginateThirdPartiesForApiService;
use Sodeker\ThirdParties\ThirdParties\Contracts\CreateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartiesContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\UpdateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesUpdateFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyInUseException;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\IndexThirdPartiesApiRequest;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\StoreLegacyThirdPartyFromCatalogApiRequest;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\StoreThirdPartyFromCatalogApiRequest;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\UpdateThirdPartiesFromCatalogApiRequest;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\ValidateThirdPartiesFromCatalogApiRequest;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\ValidateThirdPartiesUpdateFromCatalogApiRequest;

class ThirdPartyApiController extends Controller
{
    public function __construct(
        private readonly CreateThirdPartyService $createThirdPartyService,
        private readonly FindThirdPartyByIdentificationService $findThirdPartyService,
        private readonly PaginateThirdPartiesForApiService $paginateThirdPartiesForApiService,
        private readonly FindThirdPartyByUuidService $findThirdPartyByUuidService,
        private readonly UpdateThirdPartyHandler $updateThirdPartyHandler,
        private readonly ListThirdPartiesContract $listThirdParties,
    ) {}

    public function index(IndexThirdPartiesApiRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $page = isset($validated['page']) ? (int) $validated['page'] : null;
        $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : null;
        $filters = $request->except(['page', 'per_page']);

        $payload = $this->paginateThirdPartiesForApiService->execute($filters, $page, $perPage);

        return response()->json([
            'success' => true,
            'data' => $payload['data'],
            'meta' => $payload['meta'],
        ]);
    }

    /**
     * Listado de terceros vía el contrato shared (estándar de contratos, réplica
     * del listado de terceros de DataBridge). Soporta los mismos filtros por
     * columna, búsqueda global y, además, filtro por tipo(s) de tercero
     * (`third_party_type_id`, único o arreglo). Todo se delega en el contrato.
     */
    public function list(IndexThirdPartiesApiRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $page = isset($validated['page']) ? (int) $validated['page'] : null;
        $perPage = isset($validated['per_page']) ? (int) $validated['per_page'] : null;

        $filters = $request->except(['page', 'per_page']);
        if ($page !== null) {
            $filters['page'] = $page;
        }
        if ($perPage !== null) {
            $filters['per_page'] = $perPage;
        }

        return response()->json($this->listThirdParties->execute($filters)->toArray());
    }

    /**
     * Crea un solo tercero con el contrato anterior de POST third-parties/create.
     *
     * @deprecated Solo lo usa FileMaker mientras migra a POST third-parties/store.
     * Recibe el mismo cuerpo de antes y responde con el mismo formato, pero
     * valida y guarda igual que /store (CreateThirdPartyFromCatalogHandler adapta
     * el cuerpo). Cada respuesta lleva `deprecation`, con el aviso de que el
     * endpoint dejará de funcionar y qué datos se guardan distinto.
     */
    public function storeFromCatalogLegacy(
        StoreLegacyThirdPartyFromCatalogApiRequest $request,
        CreateThirdPartyFromCatalogHandler $createThirdParty,
    ): JsonResponse {
        $validated = $request->validated();
        $thirdPartyInput = $validated['third_party'] ?? [];
        $actorUuid = (string) ($validated['created_by'] ?? Auth::guard('api')->user()?->uuid);

        $result = $createThirdParty->handle(
            new CreateThirdPartyFromCatalogCommand($thirdPartyInput, $actorUuid)
        );

        if (! $result->success) {
            return $this->legacyResponse([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $result->errors !== [] ? $result->errors : ['No se pudo crear el tercero.'],
            ], 422, $result->notices);
        }

        return $this->legacyResponse([
            'success' => true,
            'data' => [
                'third_party' => $result->thirdParty?->toArrayForCatalogApi(),
                'was_created' => true,
            ],
            'message' => 'Tercero creado exitosamente',
        ], 201, $result->notices);
    }

    /**
     * Crea un lote de terceros, todo o nada: si alguno es inválido no se crea
     * ninguno y se responde 422 con el resultado de cada uno. Los que ya existían
     * quedan como `existing` (no se crea otro). La respuesta no expone ids.
     */
    public function storeFromCatalog(
        StoreThirdPartyFromCatalogApiRequest $request,
        CreateThirdPartiesFromCatalogContract $createThirdParties,
    ): JsonResponse {
        $thirdParties = $request->input('third_parties', []);
        $actorUuid = (string) ($request->input('created_by') ?? Auth::guard('api')->user()?->uuid);

        $result = $createThirdParties->execute(is_array($thirdParties) ? $thirdParties : [], $actorUuid, CreationSource::Api);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $result['errors'],
                'data' => ['results' => $result['results']],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'created' => $result['created'],
                'existing' => $result['existing'],
                'results' => $result['results'],
            ],
            'message' => "Terceros procesados: {$result['created']} creados, {$result['existing']} ya existían.",
        ], 201);
    }

    /**
     * Valida un lote de terceros con las mismas reglas de storeFromCatalog() sin
     * crear ninguno. Responde 200 aunque haya terceros inválidos: el resultado de
     * cada uno (por `ref`) viaja en `data.results`. El 422 queda para un envío
     * mal formado.
     */
    public function validateFromCatalog(
        ValidateThirdPartiesFromCatalogApiRequest $request,
        ValidateThirdPartiesFromCatalogContract $validateThirdParties,
    ): JsonResponse {
        $thirdParties = $request->input('third_parties', []);

        return response()->json([
            'success' => true,
            'data' => $validateThirdParties->execute(is_array($thirdParties) ? $thirdParties : []),
        ]);
    }

    /**
     * Actualiza un lote de terceros existentes, todo o nada: si alguno es
     * inválido no se actualiza ninguno y se responde 422 con el resultado de cada
     * uno. Solo se guardan los que cambian (`updated`); los demás quedan como
     * `unchanged`. La respuesta no expone ids.
     */
    public function updateFromCatalog(
        UpdateThirdPartiesFromCatalogApiRequest $request,
        UpdateThirdPartiesFromCatalogContract $updateThirdParties,
    ): JsonResponse {
        $thirdParties = $request->input('third_parties', []);
        $actorUuid = (string) ($request->input('updated_by') ?? Auth::guard('api')->user()?->uuid);

        $result = $updateThirdParties->execute(is_array($thirdParties) ? $thirdParties : [], $actorUuid);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $result['errors'],
                'data' => ['results' => $result['results']],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'updated' => $result['updated'],
                'unchanged' => $result['unchanged'],
                'results' => $result['results'],
            ],
            'message' => "Terceros procesados: {$result['updated']} actualizados, {$result['unchanged']} sin cambios.",
        ]);
    }

    /**
     * Valida un lote de actualizaciones con las mismas reglas de
     * updateFromCatalog() sin guardar nada. Responde 200 aunque haya terceros
     * inválidos: el resultado de cada uno (por `ref`) viaja en `data.results`,
     * con los campos que cambiarían en `changes`. El 422 queda para un envío mal
     * formado.
     */
    public function validateUpdateFromCatalog(
        ValidateThirdPartiesUpdateFromCatalogApiRequest $request,
        ValidateThirdPartiesUpdateFromCatalogContract $validateThirdParties,
    ): JsonResponse {
        $thirdParties = $request->input('third_parties', []);

        return response()->json([
            'success' => true,
            'data' => $validateThirdParties->execute(is_array($thirdParties) ? $thirdParties : []),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identification_type_id' => 'required|integer',
            'country_id' => 'nullable|integer',
            'region_id' => 'nullable|integer',
            'city_id' => 'nullable|integer',
            'issuance_city_id' => 'nullable|integer',
            'tax_regime_type_id' => 'required|array',
            'vat_responsibility' => 'nullable|integer',
            'taxpayer_type_id' => 'nullable|integer',
            'legislation_type_id' => 'nullable|integer',
            'identification_number' => 'required|string|max:20',
            'dv' => 'nullable|string',
            'first_name' => 'nullable|string|max:255',
            'other_names' => 'nullable|string|max:255',
            'first_last_name' => 'nullable|string|max:255',
            'second_last_name' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'full_name' => 'nullable|string|max:255',
            'search_name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone_code' => 'nullable|string|max:10',
            'phone_number' => 'nullable|string|max:20',
            'emails' => 'nullable|array',
            'emails.*.email_type' => 'required_with:emails|string',
            'emails.*.email' => 'required_with:emails|email|max:254',
            'contact_phone_code' => 'nullable|string|max:10',
            'contact_phone_number' => 'nullable|string|max:20',
            'status' => 'nullable|string|size:1|in:1,0',
            'third_party_types' => 'nullable|array',
            'third_party_types.*' => 'integer',
            'created_by' => 'nullable|string|size:26',
        ]);

        $validated = array_replace([
            'country_id' => null,
            'region_id' => null,
            'city_id' => null,
            'issuance_city_id' => null,
            'tax_regime_type_id' => null,
            'vat_responsibility' => null,
            'taxpayer_type_id' => null,
            'legislation_type_id' => null,
            'dv' => null,
            'first_name' => null,
            'other_names' => null,
            'first_last_name' => null,
            'second_last_name' => null,
            'full_name' => null,
            'company_name' => null,
            'search_name' => null,
            'address' => null,
            'phone_code' => null,
            'phone_number' => null,
            'emails' => [],
            'contact_phone_code' => null,
            'contact_phone_number' => null,
            'status' => '1',
        ], $validated);

        if (empty($validated['search_name'])) {
            $nameParts = [];

            if (! empty($validated['identification_number'])) {
                $nameParts[] = $validated['identification_number'];
                $nameParts[] = '-';
            }

            $nameParts = array_merge($nameParts, array_filter([
                $validated['first_name'] ?? null,
                $validated['other_names'] ?? null,
                $validated['first_last_name'] ?? null,
                $validated['second_last_name'] ?? null,
                $validated['company_name'] ?? null,
            ], fn (?string $value): bool => filled($value)));

            $validated['search_name'] = trim(implode(' ', $nameParts));
        }

        if (empty($validated['full_name'])) {
            $fullNameParts = array_filter([
                $validated['first_name'] ?? null,
                $validated['other_names'] ?? null,
                $validated['first_last_name'] ?? null,
                $validated['second_last_name'] ?? null,
                $validated['company_name'] ?? null,
            ], fn (?string $value): bool => filled($value));

            $validated['full_name'] = trim(implode(' ', $fullNameParts));
        }

        $validated['created_by'] = (string) ($validated['created_by'] ?? Auth::guard('api')->user()?->uuid);
        $validated['creationSource'] = CreationSource::Api;

        $thirdParty = $this->createThirdPartyService->execute($validated);

        return response()->json([
            'success' => true,
            'data' => ThirdPartyDTO::fromDomain($thirdParty)->toArray(),
        ], 201);
    }

    public function update(string $uuid, Request $request): JsonResponse
    {
        $current = $this->findThirdPartyByUuidService->execute($uuid);

        if (! $current) {
            return response()->json([
                'success' => false,
                'message' => 'Third party not found',
            ], 404);
        }

        $validated = $request->validate([
            'identification_type_id' => 'nullable|integer',
            'country_id' => 'nullable|integer',
            'region_id' => 'nullable|integer',
            'city_id' => 'nullable|integer',
            'issuance_city_id' => 'nullable|integer',
            'identification_number' => 'nullable|string|max:20',
            'first_name' => 'nullable|string|max:255',
            'other_names' => 'nullable|string|max:255',
            'first_last_name' => 'nullable|string|max:255',
            'second_last_name' => 'nullable|string|max:255',
            'full_name' => 'nullable|string|max:255',
            'search_name' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:20',
            'status' => 'nullable|string|size:1|in:1,0',
            'emails' => 'nullable|array',
            'emails.*.email_type' => 'required_with:emails|string',
            'emails.*.email' => 'required_with:emails|email|max:254',
        ]);

        $command = new UpdateThirdPartyCommand(
            uuid: $uuid,
            identificationTypeId: (int) ($validated['identification_type_id'] ?? $current->identificationTypeId),
            countryId: (int) ($validated['country_id'] ?? $current->countryId ?? 0),
            // El departamento acompaña a la ciudad: quien la cambia envía también
            // el suyo, incluido `null` para una ciudad sin departamento. Si la
            // clave no viaja se conserva el que el tercero ya tenga.
            regionId: array_key_exists('region_id', $validated)
                ? ($validated['region_id'] !== null ? (int) $validated['region_id'] : null)
                : $current->regionId,
            cityId: isset($validated['city_id']) ? (int) $validated['city_id'] : $current->cityId,
            issuanceCityId: isset($validated['issuance_city_id']) ? (int) $validated['issuance_city_id'] : $current->issuanceCityId,
            taxRegimeTypeId: $current->taxRegimeTypeId ?? [1],
            taxpayerTypeId: $current->taxpayerTypeId,
            vatResponsibility: $current->vatResponsibility,
            // Se conserva el tipo de legislación que el tercero ya tenga,
            // incluido `null`: la columna es nulable y el id de ese catálogo no
            // es el mismo en todos los tenants, así que caer a un `1` fijo
            // rompía la actualización con una violación de clave foránea en las
            // bases donde ese id no existe.
            legislationTypeId: $current->legislationTypeId,
            identificationNumber: (string) ($validated['identification_number'] ?? $current->identificationNumber),
            dv: $current->dv,
            firstName: $validated['first_name'] ?? $current->firstName,
            otherName: $validated['other_names'] ?? $current->otherName,
            firstLastName: $validated['first_last_name'] ?? $current->firstLastName,
            secondLastName: $validated['second_last_name'] ?? $current->secondLastName,
            fullName: $validated['full_name'] ?? $current->fullName,
            companyName: $current->companyName,
            searchName: (string) ($validated['search_name'] ?? $current->searchName),
            address: (string) ($validated['address'] ?? $current->address),
            phoneCode: $current->phoneCode ?? null,
            phoneNumber: (string) ($validated['phone_number'] ?? $current->phoneNumber),
            contactPhoneCode: $current->contactPhoneCode,
            contactPhoneNumber: $current->contactPhoneNumber,
            status: (string) ($validated['status'] ?? $current->status),
            actorUuid: (string) Auth::guard('api')->user()?->uuid,
            emails: array_key_exists('emails', $validated) ? $validated['emails'] : null,
        );

        $dto = $this->updateThirdPartyHandler->handle($command);

        return response()->json([
            'success' => true,
            'data' => $dto->toArray(),
        ]);
    }

    public function destroy(string $uuid, DeleteThirdPartyHandler $handler): JsonResponse
    {
        $current = $this->findThirdPartyByUuidService->execute($uuid);

        if (! $current) {
            return response()->json([
                'success' => false,
                'message' => 'Third party not found',
            ], 404);
        }

        try {
            $handler->handle(new DeleteThirdPartyCommand((int) $current->id));
        } catch (ThirdPartyInUseException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error_code' => 'THIRD_PARTY_IN_USE',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'data' => ['uuid' => $uuid],
        ]);
    }

    public function findByIdentification(string $identification): JsonResponse
    {
        $thirdParty = $this->findThirdPartyService->execute($identification);

        if (! $thirdParty) {
            return response()->json([
                'success' => false,
                'message' => 'Third party not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => ThirdPartyDTO::fromDomain($thirdParty)->toArray(),
        ]);
    }

    /**
     * Respuesta de POST third-parties/create con el aviso de obsolescencia: el
     * cuerpo de siempre, más `deprecation` y las cabeceras Deprecation y Link.
     *
     * @param  array<string, mixed>  $body
     * @param  list<string>  $notices  adaptaciones hechas a este tercero
     */
    private function legacyResponse(array $body, int $status, array $notices): JsonResponse
    {
        $body['deprecation'] = [
            'message' => 'POST /api/v1/third-parties/create está obsoleto y dejará de funcionar. '
                .'Migre a POST /api/v1/third-parties/store, que recibe una lista de terceros en `third_parties`, '
                .'cada uno con los mismos campos que hoy envía en `third_party`.',
            'replacement' => 'POST /api/v1/third-parties/store',
            'data_changes' => [
                'Los datos tributarios (tipo de persona, responsabilidad IVA, legislación y responsabilidades) se guardan en el perfil tributario del tercero, con fecha de vigencia.',
                'El tipo de persona se toma de taxpayer_type (PN o PJ); ya no se deduce del tipo de identificación. Si no llega, queda sin determinar.',
                'Los campos obligatorios los define la configuración de cada tipo de tercero en la empresa.',
                'Las responsabilidades se guardan y se devuelven con el código de la DIAN, O-xx (por ejemplo, O-13). /store solo acepta O-xx.',
            ],
            'notices' => array_values($notices),
        ];

        return response()->json($body, $status)
            ->header('Deprecation', 'true')
            ->header('Link', '</api/v1/third-parties/store>; rel="successor-version"');
    }
}
