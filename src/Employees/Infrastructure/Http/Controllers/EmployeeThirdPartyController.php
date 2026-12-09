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
use Sodeker\ThirdParties\Employees\Contracts\GetEmployeeExtensionContract;
use Sodeker\ThirdParties\Employees\Contracts\ListEmployeeOptionsContract;
use Sodeker\ThirdParties\Employees\Domain\Repositories\EmployeeExtensionRepositoryInterface;
use Sodeker\ThirdParties\Employees\Infrastructure\Http\Requests\SaveEmployeeThirdPartyRequest;
use Sodeker\ThirdParties\TaxProfiles\Application\DTOs\ThirdPartyTaxProfileInputDTO;
use Sodeker\ThirdParties\TaxProfiles\Contracts\GetThirdPartyTaxProfileContract;
use Sodeker\ThirdParties\TaxProfiles\Contracts\ListTaxProfileOptionsContract;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartyCommand;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\CreateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\GetThirdPartyAttachmentsByThirdPartyIdHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Handlers\UpdateThirdPartyHandler;
use Sodeker\ThirdParties\ThirdParties\Application\Services\FindThirdPartyByIdService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyAddressService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyEmailsLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\SaveThirdPartyTypesLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ThirdPartyEditPolicyService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\UpdateThirdPartyTypesLinksService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateExistThirdPartyByIdentificationNumberService;
use Sodeker\ThirdParties\ThirdParties\Contracts\GetThirdPartyEmailsContract;
use Sodeker\ThirdParties\ThirdParties\Contracts\ListThirdPartyFormCatalogsContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\ThirdPartyNameComposer;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Empleado como tercero con su extensión, desde el módulo Empleados de una app
 * (Iris): crear, guardar, editar, actualizar y ver. El tercero se maneja en
 * local con el paquete, sin la API de Suite. Los tipos son los de la empresa que
 * piden el formulario `employees` y no se eligen en la pantalla. Sin contratos:
 * los crea solo el módulo Contratos.
 *
 * Las vistas Inertia y la ruta del listado salen de `doma-third-parties.employees`.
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
    ) {}

    public function create(): Response
    {
        $moduleTypeIds = $this->moduleTypes->execute(self::MODULE);

        return Inertia::render($this->view('create'), $this->formProps() + [
            // Con un solo tipo en el módulo se asigna solo; con varios, el usuario elige entre esos.
            'defaultTypeIds' => count($moduleTypeIds) === 1 ? $moduleTypeIds : [],
        ]);
    }

    public function store(
        SaveEmployeeThirdPartyRequest $request,
        CreateThirdPartyHandler $handler,
        SaveThirdPartyTypesLinksService $typesLinks,
        SaveThirdPartyEmailsLinksService $emailsLinks,
        SaveThirdPartyAddressService $address,
    ): JsonResponse {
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

        return Inertia::render($this->view('edit'), $this->formProps() + [
            'thirdParty' => $thirdParty,
            'thirdPartyEmails' => $this->emails->execute($thirdPartyId),
            'thirdPartyAttachments' => $attachments->handle($thirdPartyId)->toArray()['data'],
            'taxProfile' => $this->taxProfiles->execute($thirdPartyId)->toFormState(),
            'extensions' => $employee ? [self::MODULE => $employee->toFormState()] : [],
            'canEditIdentificationData' => $editPolicy->canEditIdentification($thirdPartyId),
            'employeeUuid' => $employee?->uuid,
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
        $current = $find->execute($thirdPartyId);
        $actorUuid = (string) $request->user()->uuid;
        $typeIds = $this->moduleTypeIds($request);
        $name = $this->composeName($request);

        $dto = DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'))->transaction(function () use ($request, $handler, $typesLinks, $emailsLinks, $address, $actorUuid, $typeIds, $name, $current, $thirdPartyId) {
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
            // Solo cambian los tipos del módulo: los demás tipos del tercero se conservan.
            $typesLinks->execute($thirdPartyId, array_values(array_unique([...$this->otherTypeIds($current?->thirdPartyTypesId ?? []), ...$typeIds])));
            $emailsLinks->execute($thirdPartyId, (array) $request->input('emails', []), $actorUuid);
            $address->execute($thirdPartyId, $request->input('addressData'), $this->int($request->input('cityId')), $actorUuid);

            return $dto;
        });

        return response()->json(['success' => true, 'data' => $dto->toArray()]);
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

    /** ¿Ya existe la identificación? Recibe `[número, id?]` como el formulario del tercero. */
    public function validateIdentification(Request $request, ValidateExistThirdPartyByIdentificationNumberService $validate): JsonResponse
    {
        $number = $request->input('identificationNumber', $request->input('0'));
        $id = $request->input('id', $request->input('1'));

        return response()->json(['exists' => $validate->execute([(string) $number, $id ? (int) $id : null])]);
    }

    /** @return array<string, mixed> */
    private function formProps(): array
    {
        $moduleTypeIds = $this->moduleTypes->execute(self::MODULE);

        return $this->catalogs->execute() + [
            // Solo los tipos que piden el formulario del módulo: no se eligen en la pantalla.
            'thirdPartyTypes' => array_values(array_filter(
                array_map(static fn (ThirdPartyTypeDTO $type): array => $type->toArray(), $this->typesWithForms->execute()),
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
        $moduleTypeIds = $this->moduleTypes->execute(self::MODULE);
        if ($moduleTypeIds === []) {
            throw ValidationException::withMessages([
                'thirdPartyTypesId' => 'Configuración incompleta: Colaboradores no tiene un tipo tercero asociado.',
            ]);
        }

        $requested = array_values(array_intersect(array_map('intval', (array) $request->input('thirdPartyTypesId', [])), $moduleTypeIds));
        if ($requested !== []) {
            return $requested;
        }
        if (count($moduleTypeIds) === 1) {
            return $moduleTypeIds;
        }

        throw ValidationException::withMessages([
            'thirdPartyTypesId' => 'Seleccione al menos un tipo tercero.',
        ]);
    }

    /** @param list<int> $typeIds @return list<int> */
    private function otherTypeIds(array $typeIds): array
    {
        return array_values(array_diff(array_map('intval', $typeIds), $this->moduleTypes->execute(self::MODULE)));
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

        return in_array($status, [true, 1, '1', 'true'], true) ? '1' : '0';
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
