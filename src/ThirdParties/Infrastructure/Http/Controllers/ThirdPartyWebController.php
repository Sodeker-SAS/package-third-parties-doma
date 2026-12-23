<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;
use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyTypeDTO;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesWithFormsContract;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\GetThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Contracts\ListTaxProfileOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\DeleteThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\DeleteThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\GetThirdPartyAttachmentsByThirdPartyIdHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\GetThirdPartyByUuidHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\ListThirdPartiesHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\UpdateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\AutocompleteThirdPartiesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FindThirdPartySummaryByIdentificationService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\GetThirdPartyFormStateService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\RefreshThirdPartiesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyAddressService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyEmailsLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyTypesLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SuggestThirdPartiesByIdentificationService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyEditPolicyService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\UnifyThirdPartyProcessService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\UpdateThirdPartyTypesLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateExistThirdPartyByIdentificationNumberService;
use Sodeker\ThirdParties\ThirdParties\Contracts\GetThirdPartyEmailsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyFormCatalogsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ThirdPartyExtensionViewContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Exceptions\ThirdPartyInUseException;
use Sodeker\ThirdParties\ThirdParties\Domain\Gateways\ModulePermissionGatewayInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyNameComposer;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartySharedFieldsPolicy;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\FilterThirdPartiesWebRequest;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests\SaveThirdPartyWebRequest;

/**
 * Pantallas de Terceros (la maestra): listado, crear, ver, editar, guardar,
 * eliminar, validar la identificación, buscador, unificar y refrescar. La app
 * declara las rutas con sus permisos; las vistas Inertia y el código del
 * módulo salen de `doma-third-parties.third_parties`.
 *
 * Aquí se gestiona todo el tercero: tipos, formularios y extensiones que
 * aplican a la empresa. Los módulos extensión (p. ej. Colaboradores) usan su
 * propio controlador, que solo toca lo de su tipo.
 */
final class ThirdPartyWebController extends Controller
{
    /** @var array<string, ThirdPartyExtensionViewContract> */
    private array $extensionViews = [];

    /** @param iterable<ThirdPartyExtensionViewContract> $extensionViews */
    public function __construct(
        private ListThirdPartyFormCatalogsContract $catalogs,
        private ListThirdPartyTypesWithFormsContract $typesWithForms,
        private ListApplicableThirdPartyFormsContract $applicableForms,
        private ListTaxProfileOptionsContract $taxProfileOptions,
        private GetThirdPartyTaxProfileContract $taxProfiles,
        private GetThirdPartyEmailsContract $emails,
        private ThirdPartyAddressRepositoryInterface $addresses,
        private ThirdPartyNameComposer $names,
        private ResolveThirdPartyWebFormRulesService $rules,
        private ModulePermissionGatewayInterface $permissions,
        iterable $extensionViews = [],
    ) {
        foreach ($extensionViews as $view) {
            $this->extensionViews[$view->formCode()] = $view;
        }
    }

    public function index(FilterThirdPartiesWebRequest $request, ListThirdPartiesHandler $handler): Response
    {
        $permissions = [
            'view' => $this->can('view'),
            'create' => $this->can('create'),
            'edit' => $this->can('edit'),
            'delete' => $this->can('delete'),
        ];

        if (! $permissions['view']) {
            return Inertia::render($this->view('index'), [
                'canViewModule' => false,
                'permissions' => $permissions,
                'thirdParties' => [],
                'filters' => [],
                'identificationTypes' => [],
                'countries' => [],
                'regions' => [],
                'cities' => [],
                'taxpayerTypes' => [],
                'thirdPartyTypes' => [],
                'taxRegimeTypes' => [],
                'legislationTypes' => [],
            ]);
        }

        $filters = $request->validated();
        $page = (int) ($filters['page'] ?? 1);
        $perPage = (int) ($filters['per_page'] ?? 105);

        return Inertia::render($this->view('index'), $this->catalogs->execute() + [
            'canViewModule' => true,
            'permissions' => $permissions,
            'thirdParties' => $handler->handle($filters, $page, $perPage)->toArrayIndex(),
            'filters' => $filters,
            'thirdPartyTypes' => $this->types(),
            'thirdPartyForms' => $this->forms(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render($this->view('create'), $this->formProps());
    }

    /**
     * Crea el tercero. Si en Crear se eligió uno existente (llega su `id`), se
     * guarda sobre ese: ver `storeOnExisting()`.
     */
    public function store(
        SaveThirdPartyWebRequest $request,
        CreateThirdPartyHandler $handler,
        SaveThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
        UpdateThirdPartyHandler $updateHandler,
        UpdateThirdPartyTypesLinksService $updateTypesLinks,
        GetThirdPartyFormStateService $formState,
        ThirdPartySharedFieldsPolicy $sharedFields,
    ): JsonResponse {
        $existingId = $this->int($request->input('id'));
        if ($existingId !== null) {
            return $this->storeOnExisting($existingId, $request, $formState, $sharedFields, $updateHandler, $updateTypesLinks, $emailsLinks, $address);
        }

        $actorUuid = (string) $request->user()->uuid;
        $typeIds = $this->typeIds($request);
        $name = $this->composeName($request);

        [$dto, $links] = DB::connection($this->connection())->transaction(function () use ($request, $handler, $typesLinks, $emailsLinks, $address, $actorUuid, $typeIds, $name): array {
            $dto = $handler->handle(new CreateThirdPartyCommand(
                identificationTypeId: $this->int($request->input('identificationTypeId')),
                countryId: $this->int($request->input('countryId')),
                regionId: $this->int($request->input('regionId')),
                cityId: $this->int($request->input('cityId')),
                issuanceCityId: $this->int($request->input('issuanceCityId')),
                taxRegimeTypeId: array_map('intval', (array) $request->input('taxRegimeTypeId', [])),
                taxpayerTypeId: $this->int($request->input('taxpayerTypeId')),
                vatResponsibility: $request->input('vatResponsibility') ? (string) $request->input('vatResponsibility') : null,
                legislationTypeId: $this->int($request->input('legislationTypeId')),
                identificationNumber: $request->input('identificationNumber'),
                dv: $name['dv'],
                firstName: $name['firstName'],
                otherName: $name['otherName'],
                firstLastName: $name['firstLastName'],
                secondLastName: $name['secondLastName'],
                fullName: $name['fullName'],
                companyName: $name['companyName'],
                searchName: $name['searchName'],
                address: $request->input('address'),
                phoneCode: $request->input('phoneCode'),
                phoneNumber: $request->input('phoneNumber'),
                contactPhoneCode: $request->input('contactPhoneCode'),
                contactPhoneNumber: $request->input('contactPhoneNumber'),
                status: $this->status($request),
                actorUuid: $actorUuid,
                creationSource: CreationSource::Sistema,
                taxProfile: $this->taxProfileInput($request),
                extensions: (array) $request->input('extensions', []),
                thirdPartyTypeIds: $typeIds,
                actorUserId: (int) $request->user()->getAuthIdentifier(),
            ));
            $links = $typesLinks->execute((int) $dto->id, $typeIds, $actorUuid);
            $emailsLinks->execute((int) $dto->id, (array) $request->input('emails', []), $actorUuid);
            $address->execute((int) $dto->id, $request->input('addressData'), $this->int($request->input('cityId')), $actorUuid);

            return [$dto, $links];
        });

        return response()->json(['data' => $dto->toArray(), 'thirdPartyTypesLinks' => $links], 201);
    }

    public function show(string $uuid, GetThirdPartyByUuidHandler $find, GetThirdPartyAttachmentsByThirdPartyIdHandler $attachments): Response
    {
        $dto = $find->handle($uuid);
        $thirdPartyId = (int) $dto->id;

        return Inertia::render($this->view('show'), [
            'uuid' => $uuid,
            'thirdParty' => $dto->toArray(),
            'thirdPartyEmails' => $this->emails->execute($thirdPartyId),
            'thirdPartyAttachments' => $attachments->handle($thirdPartyId)->toArray()['data'],
            'thirdPartyForms' => $this->forms(),
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toArray(),
            'extensions' => $this->extensionStates($thirdPartyId, false),
        ]);
    }

    public function edit(string $uuid, GetThirdPartyByUuidHandler $find, GetThirdPartyAttachmentsByThirdPartyIdHandler $attachments, ThirdPartyEditPolicyService $editPolicy): Response
    {
        $dto = $find->handle($uuid);
        $thirdPartyId = (int) $dto->id;
        $thirdParty = $dto->toArray();
        $thirdParty['addressData'] = $this->addresses->findPayload($thirdPartyId);

        return Inertia::render($this->view('edit'), $this->formProps() + [
            'uuid' => $uuid,
            'thirdParty' => $thirdParty,
            'thirdPartyEmails' => $this->emails->execute($thirdPartyId),
            'thirdPartyAttachments' => $attachments->handle($thirdPartyId)->toArray()['data'],
            // Con cartera o comprobantes no se cambian el tipo ni el número de identificación.
            'canEditIdentificationData' => $editPolicy->canEditIdentification($thirdPartyId),
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toFormState(),
            'extensions' => $this->extensionStates($thirdPartyId, true),
        ]);
    }

    public function update(
        string $uuid,
        SaveThirdPartyWebRequest $request,
        UpdateThirdPartyHandler $handler,
        UpdateThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
    ): JsonResponse {
        [$dto, $links] = $this->persistUpdate($uuid, $request, $handler, $typesLinks, $emailsLinks, $address);

        return response()->json(['data' => $dto->toArray(), 'thirdPartyTypesLinks' => $links]);
    }

    /**
     * Sugerencias para la identificación que se digita en Crear: terceros que ya
     * la tienen. Elegir uno llena el formulario (`existing()`).
     */
    public function identificationSuggestions(Request $request, SuggestThirdPartiesByIdentificationService $suggestions): JsonResponse
    {
        return response()->json(['data' => $suggestions->execute((string) $request->query('q', ''))]);
    }

    /**
     * Datos de un tercero existente para llenar el formulario de Crear. Lo que ya
     * tiene se ve informativo: grupos de campos con dato, adjuntos guardados,
     * tipos y extensiones con datos. Con el permiso de editar se habilita con
     * «Editar»; sin él, solo se completa lo que falta.
     */
    public function existing(
        string $uuid,
        GetThirdPartyByUuidHandler $find,
        GetThirdPartyAttachmentsByThirdPartyIdHandler $attachments,
        ThirdPartyEditPolicyService $editPolicy,
        GetThirdPartyFormStateService $formState,
        ThirdPartySharedFieldsPolicy $sharedFields,
    ): JsonResponse {
        $dto = $find->handle($uuid);
        $thirdPartyId = (int) $dto->id;
        $thirdParty = $dto->toArray();
        $thirdParty['addressData'] = $this->addresses->findPayload($thirdPartyId);
        $extensions = $this->extensionStates($thirdPartyId, true);

        return response()->json(['data' => [
            'thirdParty' => $thirdParty,
            'thirdPartyEmails' => $this->emails->execute($thirdPartyId),
            'thirdPartyAttachments' => $attachments->handle($thirdPartyId)->toArray()['data'],
            'canEditIdentificationData' => $editPolicy->canEditIdentification($thirdPartyId),
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toFormState(),
            'extensions' => $extensions,
            'lockedFields' => [
                ...$sharedFields->filledGroups((array) $formState->execute($thirdPartyId)),
                'attachments',
                'types',
                ...array_map(static fn (string $code): string => "extensions.{$code}", array_keys($extensions)),
            ],
            'canUnlockFields' => $this->can('edit'),
        ]]);
    }

    /**
     * Guarda desde Crear sobre un tercero existente. Con el permiso de editar se
     * acepta todo (el formulario lo habilita con «Editar»). Sin él solo se
     * completa: lo que ya tenía se conserva, los tipos se agregan sin quitar
     * ninguno y las extensiones que ya existían no se tocan.
     */
    private function storeOnExisting(
        int $thirdPartyId,
        SaveThirdPartyWebRequest $request,
        GetThirdPartyFormStateService $formState,
        ThirdPartySharedFieldsPolicy $sharedFields,
        UpdateThirdPartyHandler $handler,
        UpdateThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
    ): JsonResponse {
        $saved = (array) $formState->execute($thirdPartyId);
        abort_if(! isset($saved['uuid']), 404);

        $kept = [];
        if (! $this->can('edit')) {
            $kept = $sharedFields->filledGroups($saved);
            $input = $sharedFields->keepCurrent($this->withSavedTaxProfile($request->all(), $saved), $saved, $kept);
            $input['thirdPartyTypesId'] = array_values(array_unique([
                ...array_map('intval', (array) ($saved['thirdPartyTypesId'] ?? [])),
                ...$this->typeIds($request),
            ]));
            $input['extensions'] = array_diff_key((array) ($input['extensions'] ?? []), $this->extensionStates($thirdPartyId, true));
            $request->merge($input);
        }

        [$dto, $links] = $this->persistUpdate(
            (string) $saved['uuid'], $request, $handler, $typesLinks, $emailsLinks, $address,
            keepEmails: in_array('emails', $kept, true),
            keepAddress: in_array('address', $kept, true),
        );

        return response()->json(['data' => $dto->toArray(), 'thirdPartyTypesLinks' => $links]);
    }

    /**
     * Actualiza el tercero con sus tipos, correos y dirección. Los correos y la
     * dirección que se conservan no se tocan.
     *
     * @return array{0: ThirdPartyDTO, 1: mixed}
     */
    private function persistUpdate(
        string $uuid,
        SaveThirdPartyWebRequest $request,
        UpdateThirdPartyHandler $handler,
        UpdateThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
        bool $keepEmails = false,
        bool $keepAddress = false,
    ): array {
        $actorUuid = (string) $request->user()->uuid;
        $typeIds = $this->typeIds($request);
        $name = $this->composeName($request);

        return DB::connection($this->connection())->transaction(function () use ($uuid, $request, $handler, $typesLinks, $emailsLinks, $address, $actorUuid, $typeIds, $name, $keepEmails, $keepAddress): array {
            $dto = $handler->handle(new UpdateThirdPartyCommand(
                uuid: $uuid,
                identificationTypeId: $this->int($request->input('identificationTypeId')),
                countryId: $this->int($request->input('countryId')),
                regionId: $this->int($request->input('regionId')),
                cityId: $this->int($request->input('cityId')),
                issuanceCityId: $this->int($request->input('issuanceCityId')),
                taxRegimeTypeId: array_map('intval', (array) $request->input('taxRegimeTypeId', [])),
                taxpayerTypeId: $this->int($request->input('taxpayerTypeId')),
                vatResponsibility: $request->input('vatResponsibility') ? (string) $request->input('vatResponsibility') : null,
                legislationTypeId: $this->int($request->input('legislationTypeId')),
                identificationNumber: $request->input('identificationNumber'),
                dv: $name['dv'],
                firstName: $name['firstName'],
                otherName: $name['otherName'],
                firstLastName: $name['firstLastName'],
                secondLastName: $name['secondLastName'],
                fullName: $name['fullName'],
                companyName: $name['companyName'],
                searchName: $name['searchName'],
                address: $request->input('address'),
                phoneCode: $request->input('phoneCode'),
                phoneNumber: $request->input('phoneNumber'),
                contactPhoneCode: $request->input('contactPhoneCode'),
                contactPhoneNumber: $request->input('contactPhoneNumber'),
                status: $this->status($request),
                actorUuid: $actorUuid,
                taxProfile: $this->taxProfileInput($request),
                extensions: (array) $request->input('extensions', []),
                thirdPartyTypeIds: $typeIds,
                actorUserId: (int) $request->user()->getAuthIdentifier(),
            ));
            $links = $typesLinks->execute((int) $dto->id, $typeIds);
            if (! $keepEmails) {
                $emailsLinks->execute((int) $dto->id, (array) $request->input('emails', []), $actorUuid);
            }
            if (! $keepAddress) {
                $address->execute((int) $dto->id, $request->input('addressData'), $this->int($request->input('cityId')), $actorUuid);
            }

            return [$dto, $links];
        });
    }

    /** Un tercero en uso no se elimina (lo decide el paquete al intentarlo): se puede inactivar. */
    public function destroy(int $id, DeleteThirdPartyHandler $handler): JsonResponse|HttpResponse
    {
        try {
            // El handler borra en una transacción el tercero, sus registros propios y sus extensiones.
            $handler->handle(new DeleteThirdPartyCommand($id));
        } catch (ThirdPartyInUseException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->noContent();
    }

    /**
     * ¿Ya existe la identificación? Recibe `[número, id?]` (o `identificationNumber`
     * e `id`). Si existe, devuelve el tercero resumido para ofrecer ir a él.
     */
    public function validateIdentification(Request $request, ValidateExistThirdPartyByIdentificationNumberService $validate, FindThirdPartySummaryByIdentificationService $summaries): JsonResponse
    {
        $number = (string) $request->input('identificationNumber', $request->input('0'));
        $id = $request->input('id', $request->input('1'));
        $id = $id ? (int) $id : null;

        $exists = $validate->execute([$number, $id]);

        return response()->json(['exists' => $exists, 'thirdParty' => $exists ? $summaries->execute($number, $id) : null]);
    }

    /** Autocompletar de terceros (bodegas, productos, proyectos, equipos, unificar). */
    public function search(Request $request, AutocompleteThirdPartiesService $search): JsonResponse
    {
        return response()->json($search->execute(
            query: (string) $request->get('q', ''),
            fields: $this->jsonInput($request, 'fields', []),
            limit: (int) $request->get('limit', 10),
            filters: $this->jsonInput($request, 'filters', []),
            selectFields: $this->jsonInput($request, 'selectFields', []),
        ));
    }

    public function unify(Request $request, UnifyThirdPartyProcessService $unify): JsonResponse
    {
        $unify->execute([
            'fromThirdPartyId' => $request->input('fromThirdPartyId'),
            // 0: el tercero origen queda activo; 1: se inactiva.
            'disableBadThirdParty' => $request->input('disableBadThirdPartyOption') ?? 0,
            'toThirdPartyId' => $request->input('toThirdPartyId'),
            'actorId' => $request->user()->getAuthIdentifier(),
            // Sin cuentas ni fechas se unifica todo.
            'accountsList' => $request->input('accountsList') ?? [],
            'startDate' => $request->input('startDate'),
            'endDate' => $request->input('endDate'),
        ]);

        return response()->json(['status' => 'ok', 'message' => 'Terceros unificados correctamente']);
    }

    public function refresh(Request $request, RefreshThirdPartiesService $refresh): JsonResponse
    {
        return response()->json(['status' => 'ok', 'thirdParties' => $refresh->execute((array) $request->input('uuids', []))->toArrayIndex()]);
    }

    /** @return array<string, mixed> */
    private function formProps(): array
    {
        return $this->catalogs->execute() + [
            'thirdPartyTypes' => $this->types(),
            'thirdPartyForms' => $this->forms(),
            'taxProfileOptions' => $this->taxProfileOptions->execute(),
            'canEditAdvancedTaxProfile' => $this->can('advancedTaxProfile'),
            'extensionOptions' => $this->extensionOptions(),
        ];
    }

    /**
     * Tipos de la empresa, también los inactivos: el tercero que ya tiene uno conserva
     * sus pestañas y se puede filtrar por él; el selector del formulario solo ofrece
     * los activos para asignar.
     *
     * @return list<array<string, mixed>>
     */
    private function types(): array
    {
        return array_map(static fn (ThirdPartyTypeDTO $type): array => $type->toArray(), $this->typesWithForms->execute(onlyActive: false));
    }

    /** @return list<array<string, mixed>> */
    private function forms(): array
    {
        return array_map(static fn (ThirdPartyFormDTO $form): array => $form->toArray(), $this->applicableForms->execute());
    }

    /**
     * Extensiones cuyo formulario aplica a la empresa (sin Iris no se lee la
     * tabla de Colaboradores, que no existe).
     *
     * @return array<string, ThirdPartyExtensionViewContract>
     */
    private function applicableExtensions(): array
    {
        $codes = array_column($this->forms(), 'code');

        return array_filter($this->extensionViews, static fn (string $code): bool => in_array($code, $codes, true), ARRAY_FILTER_USE_KEY);
    }

    /** @return array<string, array<string, mixed>> */
    private function extensionOptions(): array
    {
        return array_map(static fn (ThirdPartyExtensionViewContract $view): array => $view->options(), $this->applicableExtensions());
    }

    /** @return array<string, array<string, mixed>> */
    private function extensionStates(int $thirdPartyId, bool $forForm): array
    {
        return array_filter(array_map(
            static fn (ThirdPartyExtensionViewContract $view): ?array => $view->state($thirdPartyId, $forForm),
            $this->applicableExtensions(),
        ), static fn (?array $state): bool => $state !== null);
    }

    /** Tipos elegidos; sin tipos es un tercero base. @return list<int> */
    private function typeIds(Request $request): array
    {
        return array_values(array_map('intval', (array) $request->input('thirdPartyTypesId', [])));
    }

    /** @return array{fullName: string, searchName: string, firstName: ?string, otherName: ?string, firstLastName: ?string, secondLastName: ?string, companyName: ?string, dv: ?string} */
    private function composeName(Request $request): array
    {
        $identificationTypeId = $this->int($request->input('identificationTypeId'));

        return $this->names->compose(
            $identificationTypeId ? $this->rules->identificationTypeCode($identificationTypeId) : null,
            $request->input('identificationNumber'),
            $request->input('fullName'),
            $request->input('companyName'),
            $request->input('firstName'),
            $request->input('otherName'),
            $request->input('firstLastName'),
            $request->input('secondLastName'),
            $request->input('dv'),
        );
    }

    /**
     * Perfil tributario del formulario (Información RUT): el bloque `taxProfile`
     * con persona, IVA y legislación en la raíz. Sin bloque, se guardan los de la
     * raíz con vigencia desde hoy.
     */
    private function taxProfileInput(Request $request): ?ThirdPartyTaxProfileInputDTO
    {
        $profile = $request->input('taxProfile');

        return is_array($profile)
            ? ThirdPartyTaxProfileInputDTO::fromForm($profile, $this->int($request->input('taxpayerTypeId')), $request->input('vatResponsibility'), $this->int($request->input('legislationTypeId')))
            : null;
    }

    /** Activo e incompleto se guardan activos: al guardar el formulario se completó. */
    private function status(Request $request): string
    {
        return in_array($request->input('status', '1'), [true, 1, '1', 'true', 2, '2'], true) ? '1' : '0';
    }

    private function int(mixed $value): ?int
    {
        return $value === null || $value === '' || (int) $value <= 0 ? null : (int) $value;
    }

    /** Parámetros del buscador que llegan como JSON en la query (o ya como arreglo). @return array<mixed> */
    private function jsonInput(Request $request, string $key, array $default): array
    {
        $value = $request->input($key);
        if (is_array($value)) {
            return $value;
        }

        return is_string($value) && $value !== '' ? (json_decode($value, true) ?? $default) : $default;
    }

    /**
     * Sin bloque `taxProfile` en la entrada se parte del perfil guardado, para
     * que lo que no llegó no se lea como vacío.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $saved
     * @return array<string, mixed>
     */
    private function withSavedTaxProfile(array $input, array $saved): array
    {
        if (! is_array($input['taxProfile'] ?? null)) {
            $input['taxProfile'] = $saved['taxProfile'] ?? null;
        }

        return $input;
    }

    private function can(string $action): bool
    {
        return $this->permissions->can((string) config('doma-third-parties.third_parties.permission_module', 'thirdParties'), $action);
    }

    private function connection(): string
    {
        return (string) config('doma-third-parties.connections.tenant', 'tenant');
    }

    private function view(string $key): string
    {
        return (string) config("doma-third-parties.third_parties.views.{$key}", 'ThirdParties/'.ucfirst($key));
    }
}
