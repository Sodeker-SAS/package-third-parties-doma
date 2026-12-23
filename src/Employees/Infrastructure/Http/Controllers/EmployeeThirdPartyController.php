<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;
use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyTypeDTO;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesForModuleContract;
use Sodeker\ThirdParties\Catalog\Contracts\ListThirdPartyTypesWithFormsContract;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;
use Sodeker\ThirdParties\Employees\Application\Services\SuggestEmployeeThirdPartiesService;
use Sodeker\ThirdParties\Employees\Contracts\GetEmployeeExtensionContract;
use Sodeker\ThirdParties\Employees\Contracts\ListEmployeeOptionsContract;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\Employees\Infrastructure\Http\Requests\SaveEmployeeThirdPartyRequest;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\GetThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Contracts\ListTaxProfileOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyDTO;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\GetThirdPartyAttachmentsByThirdPartyIdHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\UpdateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FindThirdPartyByIdService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FindThirdPartySummaryByIdentificationService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\GetThirdPartyFormStateService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyAddressService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyEmailsLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyTypesLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyEditPolicyService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\UpdateThirdPartyTypesLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateExistThirdPartyByIdentificationNumberService;
use Sodeker\ThirdParties\ThirdParties\Contracts\GetThirdPartyEmailsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyFormCatalogsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Gateways\ModulePermissionGatewayInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyNameComposer;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartySharedFieldsPolicy;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Empleado como tercero con su extensión, desde el módulo Empleados de una app
 * (Iris): crear, guardar, editar, actualizar y ver. El tercero se maneja en
 * local con el paquete, sin la API de Suite. Los tipos son los de la empresa que
 * piden el formulario `employees` y no se eligen en la pantalla. Sin contratos:
 * los crea solo el módulo Contratos.
 *
 * Un tercero compartido (sin tipos o con tipos de otros módulos) se ve con lo
 * que ya tiene como informativo: con el permiso de editar del módulo se
 * habilita con «Editar»; sin él, solo se completa lo que falta y el servidor
 * conserva lo guardado. Lo que el módulo no muestra (otros tipos, el perfil
 * tributario si sus tipos no lo piden, otras extensiones) nunca se descarta.
 *
 * Las vistas Inertia y el código de permisos salen de `doma-third-parties.employees`.
 */
final class EmployeeThirdPartyController extends Controller
{
    private const MODULE = 'employees';

    public function __construct(
        private ListThirdPartyFormCatalogsContract $catalogs,
        private ListThirdPartyTypesWithFormsContract $typesWithForms,
        private ListThirdPartyTypesForModuleContract $moduleTypes,
        private ListApplicableThirdPartyFormsContract $applicableForms,
        private ListTaxProfileOptionsContract $taxProfileOptions,
        private ListEmployeeOptionsContract $employeeOptions,
        private GetThirdPartyTaxProfileContract $taxProfiles,
        private GetEmployeeExtensionContract $employees,
        private EmployeeExtensionRepositoryInterface $employeeRepository,
        private GetThirdPartyEmailsContract $emails,
        private ThirdPartyAddressRepositoryInterface $addresses,
        private SharedCatalogRepositoryInterface $sharedCatalogs,
        private ThirdPartyNameComposer $names,
        private ResolveThirdPartyWebFormRulesService $rules,
        private ResolveThirdPartyFormsContract $resolveForms,
        private GetThirdPartyFormStateService $formState,
        private ThirdPartySharedFieldsPolicy $sharedFields,
        private ModulePermissionGatewayInterface $permissions,
    ) {}

    public function create(): Response
    {
        $moduleTypeIds = $this->moduleTypes->execute(self::MODULE);

        return Inertia::render($this->view('create'), $this->formProps() + [
            // Con un solo tipo en el módulo se asigna solo; con varios, el usuario elige entre esos.
            'defaultTypeIds' => count($moduleTypeIds) === 1 ? $moduleTypeIds : [],
        ]);
    }

    /**
     * Crea el colaborador. Si en Crear se eligió un tercero que ya existe (llega
     * su `id`), se guarda sobre ese tercero: sin el permiso de editar solo se
     * completa lo que le falta y no se le quita ningún tipo.
     */
    public function store(
        SaveEmployeeThirdPartyRequest $request,
        CreateThirdPartyHandler $handler,
        SaveThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
        FindThirdPartyByIdService $find,
        UpdateThirdPartyHandler $updateHandler,
        UpdateThirdPartyTypesLinksService $updateTypesLinks,
    ): JsonResponse {
        $existingId = $this->int($request->input('id'));
        if ($existingId !== null) {
            abort_if($find->execute($existingId) === null, 404);
            if ($this->employees->execute($existingId) !== null) {
                return response()->json([
                    'success' => false,
                    'message' => 'El tercero ya es colaborador.',
                    'error_code' => 'EMPLOYEE_ALREADY_EXISTS',
                ], 409);
            }

            $saved = (array) $this->formState->execute($existingId);
            $canEdit = $this->permissions->can($this->permissionModule(), 'edit');
            $access = ['enforced' => $canEdit ? [] : $this->sharedFields->filledGroups($saved), 'keepModuleTypes' => ! $canEdit];
            $dto = $this->saveOnExisting($existingId, $saved, $access, $request, $find, $updateHandler, $updateTypesLinks, $emailsLinks, $address);

            return response()->json(['success' => true, 'data' => $dto->toArray()], 201);
        }

        $actorUuid = (string) $request->user()->uuid;
        $typeIds = $this->moduleTypeIds($request);
        $name = $this->composeName($request);

        $dto = DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'))->transaction(function () use ($request, $handler, $typesLinks, $emailsLinks, $address, $actorUuid, $typeIds, $name) {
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
            $typesLinks->execute((int) $dto->id, $typeIds, $actorUuid);
            $emailsLinks->execute((int) $dto->id, (array) $request->input('emails', []), $actorUuid);
            $address->execute((int) $dto->id, $request->input('addressData'), $this->int($request->input('cityId')), $actorUuid);

            return $dto;
        });

        return response()->json(['success' => true, 'data' => $dto->toArray()], 201);
    }

    public function edit(string $uuid, FindThirdPartyByIdService $find, ThirdPartyEditPolicyService $editPolicy, GetThirdPartyAttachmentsByThirdPartyIdHandler $attachments): Response
    {
        $thirdPartyId = $this->resolveThirdPartyId($uuid, $find);
        $thirdParty = $find->execute($thirdPartyId)?->toArray() ?? [];
        $thirdParty['addressData'] = $this->addresses->findPayload($thirdPartyId);
        $employee = $this->employees->execute($thirdPartyId);
        $access = $this->sharedAccess((array) $this->formState->execute($thirdPartyId), $employee !== null);

        return Inertia::render($this->view('edit'), $this->formProps() + [
            'thirdParty' => $thirdParty,
            'thirdPartyEmails' => $this->emails->execute($thirdPartyId),
            'thirdPartyAttachments' => $attachments->handle($thirdPartyId)->toArray()['data'],
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toFormState(),
            'extensions' => $employee ? [self::MODULE => $employee->toFormState()] : [],
            'canEditIdentificationData' => $editPolicy->canEditIdentification($thirdPartyId),
            'employeeUuid' => $employee?->uuid,
            // Lo que el tercero ya tiene y es de otros módulos: informativo.
            'lockedFields' => $access['locked'],
            'canUnlockFields' => $access['canUnlock'],
        ]);
    }

    public function update(
        string $uuid,
        SaveEmployeeThirdPartyRequest $request,
        FindThirdPartyByIdService $find,
        UpdateThirdPartyHandler $handler,
        UpdateThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
    ): JsonResponse {
        $thirdPartyId = $this->resolveThirdPartyId($uuid, $find);
        $saved = (array) $this->formState->execute($thirdPartyId);
        $access = $this->sharedAccess($saved, $this->employees->execute($thirdPartyId) !== null);
        $dto = $this->saveOnExisting($thirdPartyId, $saved, $access + ['keepModuleTypes' => false], $request, $find, $handler, $typesLinks, $emailsLinks, $address);

        return response()->json(['success' => true, 'data' => $dto->toArray()]);
    }

    /**
     * Sugerencias para la identificación que se digita en Crear: terceros que ya
     * la tienen, con `inModule` en los que ya son colaboradores. Elegir uno llena
     * el formulario (`existing()`).
     */
    public function identificationSuggestions(Request $request, SuggestEmployeeThirdPartiesService $suggestions): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $suggestions->execute((string) $request->query('q', ''))]);
    }

    /**
     * Datos de un tercero que ya existe para llenar el formulario de Crear. Lo que
     * ya tiene se ve informativo; con el permiso de editar se habilita con
     * «Editar». Un tercero que ya es colaborador no se vuelve a crear.
     */
    public function existing(string $uuid, FindThirdPartyByIdService $find, ThirdPartyEditPolicyService $editPolicy, GetThirdPartyAttachmentsByThirdPartyIdHandler $attachments): JsonResponse
    {
        $thirdPartyId = $this->sharedCatalogs->thirdPartyIdByUuid($uuid);
        $thirdParty = $thirdPartyId !== null ? $find->execute($thirdPartyId)?->toArray() : null;
        abort_if($thirdParty === null, 404);
        if ($this->employees->execute($thirdPartyId) !== null) {
            return response()->json([
                'success' => false,
                'message' => 'El tercero ya es colaborador.',
                'error_code' => 'EMPLOYEE_ALREADY_EXISTS',
            ], 409);
        }

        $thirdParty['addressData'] = $this->addresses->findPayload($thirdPartyId);

        return response()->json(['success' => true, 'data' => [
            'thirdParty' => $thirdParty,
            'thirdPartyEmails' => $this->emails->execute($thirdPartyId),
            'thirdPartyAttachments' => $attachments->handle($thirdPartyId)->toArray()['data'],
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toFormState(),
            'extensions' => [],
            'canEditIdentificationData' => $editPolicy->canEditIdentification($thirdPartyId),
            'lockedFields' => [...$this->sharedFields->filledGroups((array) $this->formState->execute($thirdPartyId)), 'attachments', 'types'],
            'canUnlockFields' => $this->permissions->can($this->permissionModule(), 'edit'),
        ]]);
    }

    /**
     * Guarda sobre un tercero que ya existe. Los grupos que se conservan no
     * cambian (correos y dirección ni se tocan) y los tipos de otros módulos
     * siempre se mantienen; con `keepModuleTypes` tampoco se quitan los del
     * módulo que ya tenía.
     *
     * @param  array<string, mixed>  $saved
     * @param  array{enforced: list<string>, keepModuleTypes: bool}  $access
     */
    private function saveOnExisting(
        int $thirdPartyId,
        array $saved,
        array $access,
        SaveEmployeeThirdPartyRequest $request,
        FindThirdPartyByIdService $find,
        UpdateThirdPartyHandler $handler,
        UpdateThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
    ): ThirdPartyDTO {
        $current = $find->execute($thirdPartyId);
        $keep = $this->keepCurrentGroups($access);
        $request->merge($this->sharedFields->keepCurrent($this->withTaxProfile($request->all(), $saved), $saved, $keep));
        $keepEmails = in_array('emails', $keep, true);
        $keepAddress = in_array('address', $keep, true);
        $actorUuid = (string) $request->user()->uuid;
        $typeIds = $this->moduleTypeIds($request);
        $currentTypeIds = array_map('intval', $current?->thirdPartyTypesId ?? []);
        $keptTypeIds = $access['keepModuleTypes'] ? $currentTypeIds : $this->otherTypeIds($currentTypeIds);
        $name = $this->composeName($request);

        return DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'))->transaction(function () use ($request, $handler, $typesLinks, $emailsLinks, $address, $actorUuid, $typeIds, $keptTypeIds, $name, $current, $thirdPartyId, $keepEmails, $keepAddress) {
            $dto = $handler->handle(new UpdateThirdPartyCommand(
                uuid: (string) $current->uuid,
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
            $typesLinks->execute($thirdPartyId, array_values(array_unique([...$keptTypeIds, ...$typeIds])));
            // Correos y dirección que ya tenía y que el usuario no puede cambiar: no se tocan.
            if (! $keepEmails) {
                $emailsLinks->execute($thirdPartyId, (array) $request->input('emails', []), $actorUuid);
            }
            if (! $keepAddress) {
                $address->execute($thirdPartyId, $request->input('addressData'), $this->int($request->input('cityId')), $actorUuid);
            }

            return $dto;
        });
    }

    public function show(string $uuid, FindThirdPartyByIdService $find, GetThirdPartyAttachmentsByThirdPartyIdHandler $attachments): Response
    {
        $thirdPartyId = $this->resolveThirdPartyId($uuid, $find);
        $employee = $this->employees->execute($thirdPartyId);

        return Inertia::render($this->view('show'), [
            'thirdParty' => $find->execute($thirdPartyId)?->toArray(),
            'thirdPartyEmails' => $this->emails->execute($thirdPartyId),
            'thirdPartyAttachments' => $attachments->handle($thirdPartyId)->toArray()['data'],
            'thirdPartyForms' => $this->forms(),
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toArray(),
            'extensions' => $employee ? [self::MODULE => $employee->toArray()] : [],
            'employeeUuid' => $employee?->uuid,
        ]);
    }

    /**
     * ¿Ya existe la identificación? Recibe `[número, id?]` como el formulario del
     * tercero. Si existe, devuelve el tercero resumido para ofrecer usarlo, con
     * `inModule` cuando ya es colaborador.
     */
    public function validateIdentification(Request $request, ValidateExistThirdPartyByIdentificationNumberService $validate, FindThirdPartySummaryByIdentificationService $summaries): JsonResponse
    {
        $number = (string) $request->input('identificationNumber', $request->input('0'));
        $id = $request->input('id', $request->input('1'));
        $id = $id ? (int) $id : null;

        $exists = $validate->execute([$number, $id]);
        $summary = $exists ? $summaries->execute($number, $id) : null;
        if ($summary !== null) {
            $employee = $this->employees->execute($summary['id']);
            $summary += ['inModule' => $employee !== null, 'employeeUuid' => $employee?->uuid];
        }

        return response()->json(['exists' => $exists, 'thirdParty' => $summary]);
    }

    /**
     * Qué ve bloqueado el usuario y qué conserva el servidor. Restringido: el
     * tercero es compartido, o el usuario no tiene el permiso de editar (entra
     * por «completar» con el de crear). Con el permiso de editar se puede
     * habilitar lo bloqueado; sin él, un colaborador que ya existe no se toca.
     *
     * @param  array<string, mixed>  $saved
     * @return array{locked: list<string>, canUnlock: bool, enforced: list<string>}
     */
    private function sharedAccess(array $saved, bool $inModule): array
    {
        $canEdit = $this->permissions->can($this->permissionModule(), 'edit');
        abort_if($inModule && ! $canEdit, 403);

        $shared = $this->sharedFields->isShared((array) ($saved['thirdPartyTypesId'] ?? []), $this->moduleTypes->execute(self::MODULE, onlyActive: false));
        $restricted = $shared || ! $canEdit;
        $locked = $restricted ? $this->sharedFields->filledGroups($saved) : [];
        // Sin el permiso de editar los adjuntos guardados no se quitan (la ruta lo exige).
        $shown = $canEdit ? $locked : [...$locked, 'attachments'];

        return ['locked' => $shown, 'canUnlock' => $restricted && $canEdit, 'enforced' => $canEdit ? [] : $locked];
    }

    /**
     * Grupos que se guardan tal como estaban: los bloqueados que el usuario no
     * puede habilitar y el perfil tributario si los tipos del módulo no lo piden
     * (no se ve, así que no se descarta).
     *
     * @param  array{enforced: list<string>}  $access
     * @return list<string>
     */
    private function keepCurrentGroups(array $access): array
    {
        $outOfScope = $this->resolveForms->forTypes($this->moduleTypes->execute(self::MODULE, onlyActive: false))->hasForm('taxProfile')
            ? []
            : ThirdPartySharedFieldsPolicy::TAX_GROUPS;

        return array_values(array_unique([...$access['enforced'], ...$outOfScope]));
    }

    /**
     * Sin bloque `taxProfile` en la entrada se parte del perfil guardado, para
     * que lo que no llegó no se lea como vacío.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $saved
     * @return array<string, mixed>
     */
    private function withTaxProfile(array $input, array $saved): array
    {
        if (! is_array($input['taxProfile'] ?? null)) {
            $input['taxProfile'] = $saved['taxProfile'] ?? null;
        }

        return $input;
    }

    private function permissionModule(): string
    {
        return (string) config('doma-third-parties.employees.permission_module', 'employees');
    }

    /** @return array<string, mixed> */
    private function formProps(): array
    {
        $moduleTypeIds = $this->moduleTypes->execute(self::MODULE, onlyActive: false);

        return $this->catalogs->execute() + [
            // Solo los tipos que piden el formulario del módulo: no se eligen en la pantalla.
            // También los inactivos: el tercero que ya los tiene conserva sus pestañas.
            'thirdPartyTypes' => array_values(array_filter(
                array_map(static fn (ThirdPartyTypeDTO $type): array => $type->toArray(), $this->typesWithForms->execute(onlyActive: false)),
                static fn (array $type): bool => in_array((int) $type['id'], $moduleTypeIds, true),
            )),
            'thirdPartyForms' => $this->forms(),
            'taxProfileOptions' => $this->taxProfileOptions->execute(),
            'extensionOptions' => [self::MODULE => $this->employeeOptions->execute()],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function forms(): array
    {
        return array_map(static fn (ThirdPartyFormDTO $form): array => $form->toArray(), $this->applicableForms->execute());
    }

    /**
     * Tipos del módulo que trae la petición. Con un solo tipo en el módulo se
     * asigna solo; con varios, el usuario debe elegir al menos uno de esos. Sin
     * tipos asociados al módulo la configuración está incompleta.
     *
     * @return list<int>
     */
    private function moduleTypeIds(Request $request): array
    {
        $moduleTypeIds = $this->moduleTypes->execute(self::MODULE, onlyActive: false);
        if ($moduleTypeIds === []) {
            throw ValidationException::withMessages([
                'thirdPartyTypesId' => 'Configuración incompleta: Colaboradores no tiene un tipo tercero asociado.',
            ]);
        }

        $requested = array_values(array_intersect(array_map('intval', (array) $request->input('thirdPartyTypesId', [])), $moduleTypeIds));
        if ($requested !== []) {
            return $requested;
        }
        // Sin elegir, se asigna el único tipo activo del módulo. Si solo tiene uno y está
        // inactivo, se asigna igual y al guardar se rechaza con su motivo.
        $active = $this->moduleTypes->execute(self::MODULE);
        $assignable = $active !== [] ? $active : $moduleTypeIds;
        if (count($assignable) === 1) {
            return $assignable;
        }

        throw ValidationException::withMessages([
            'thirdPartyTypesId' => 'Seleccione al menos un tipo tercero.',
        ]);
    }

    /** @param list<int> $typeIds @return list<int> */
    private function otherTypeIds(array $typeIds): array
    {
        return array_values(array_diff(array_map('intval', $typeIds), $this->moduleTypes->execute(self::MODULE, onlyActive: false)));
    }

    /** El uuid de la ruta puede ser el del empleado o el del tercero. */
    private function resolveThirdPartyId(string $uuid, FindThirdPartyByIdService $find): int
    {
        $thirdPartyId = $this->employeeRepository->thirdPartyIdByEmployeeUuid($uuid)
            ?? $this->sharedCatalogs->thirdPartyIdByUuid($uuid);

        abort_if($thirdPartyId === null || $find->execute($thirdPartyId) === null, 404);

        return $thirdPartyId;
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

    private function taxProfileInput(Request $request): ?ThirdPartyTaxProfileInputDTO
    {
        $profile = $request->input('taxProfile');

        return is_array($profile)
            ? ThirdPartyTaxProfileInputDTO::fromForm($profile, $this->int($request->input('taxpayerTypeId')), $request->input('vatResponsibility'), $this->int($request->input('legislationTypeId')))
            : null;
    }

    private function status(Request $request): string
    {
        $status = $request->input('status', '1');

        // Incompleto ('2') se guarda activo: al guardarlo se completó.
        return in_array($status, [true, 1, '1', 'true', 2, '2'], true) ? '1' : '0';
    }

    private function int(mixed $value): ?int
    {
        return $value === null || $value === '' || (int) $value <= 0 ? null : (int) $value;
    }

    private function view(string $key): string
    {
        return (string) config("doma-third-parties.employees.views.{$key}", 'Employees/'.ucfirst($key));
    }
}
