# Contrato ThirdParties — Listado (`Sodeker\ThirdParties\ThirdParties\Contracts`)

Lectura de terceros (`shd_third_parties`) para otros módulos, sin acoplarse al
repositorio del módulo dueño. Réplica del listado de terceros de **DataBridge
(SAT)**, pero **sin `listing`** (el módulo ES el listado) y resolviendo contra el
Eloquent propio.

Implementación: `Sodeker\ThirdParties\ThirdParties\Application\Services\ListThirdPartiesLookupService`.

## Firma

```php
public function execute(?array $filters = null, bool $matchAny = false): ThirdPartiesListDTO;
```

## Filtros

| Clave | Efecto |
|-------|--------|
| `['columna' => 'valor']` | Filtra por columna de `shd_third_parties` (texto = ILIKE; id/uuid = exacto) |
| `['columna' => [v1, v2]]` | WHERE IN |
| `search` | Búsqueda global; en terceros apunta **solo** a `search_name` |
| `third_party_type_code` | `string` o `array<string>`: terceros que tengan **alguno** de esos tipos, por código (sin importar mayúsculas). Es la forma de filtrar por tipo: los códigos base salen de `BaseThirdPartyType` |
| `third_party_type_id` | `int` o `array<int>`: lo mismo, por id del tipo. Si llegan códigos e ids, basta con cumplir uno de los dos |
| `include_change_history` | Si falta, `change_history` no participa como filtro |
| `page` + `per_page` | Paginan. **Si faltan, devuelve TODOS sin límite** |

**Filtro por tipo, falla cerrado:** si la clave llega con una lista vacía, con códigos
que la empresa no tiene o con tipos borrados, el listado viene **vacío**, nunca con todos
los terceros. Sin la clave (o con `null` o `''`) no se filtra por tipo.

`matchAny`: `false` (AND, por defecto) exige todas las columnas; `true` (OR) basta
con una. (Hoy `BaseSearchRepository` solo aplica AND; se propaga para futura
compatibilidad, igual que en `ThirdPartyEmailsLinks`.)

## Respuesta

`success / data / meta`. Cada fila en `data` en `camelCase` con las etiquetas de
catálogo (`country`, `city`, `identificationType`, …) y los agregados
`thirdPartyTypesId` / `thirdPartyTypes` y `taxRegimeTypeId` / `taxRegimeType`
(misma forma que la salida del listado de terceros de DataBridge). Con
paginación, `meta` incluye `current_page`, `per_page`, `last_page`.

## Ejemplos

```php
// Todos los terceros (sin paginar)
$rows = $this->list->execute()->getData();

// Filtrado + paginado
$dto = $this->list->execute(['search' => 'ACME', 'page' => 1, 'per_page' => 15]);

// Solo clientes, o clientes y proveedores en el mismo listado
use Sodeker\ThirdParties\Catalog\Contracts\BaseThirdPartyType;

$customers = $this->list->execute(['third_party_type_code' => BaseThirdPartyType::Customer->value])->getData();
$both = $this->list->execute([
    'third_party_type_code' => [BaseThirdPartyType::Customer->value, BaseThirdPartyType::Supplier->value],
    'search' => 'acme',
    'page' => 1,
    'per_page' => 20,
])->getData();
```

## Validar el tipo de un tercero elegido (`FilterThirdPartiesByTypeContract`)

Al guardar, la guarda de servidor confirma que el tercero elegido en un campo es del tipo
que ese campo exige (SEM-17): el navegador no decide.

```php
public function idsWithTypes(array $thirdPartyIds, array $typeCodes): array; // list<int>
```

Devuelve, de los ids recibidos, los que tienen **alguno** de esos tipos (por código, sin
tipos ni vínculos borrados). Lista vacía de ids o de códigos: `[]`.

```php
$valid = $this->thirdPartyTypes->idsWithTypes([$epsId], [BaseThirdPartyType::Eps->value]);
if ($valid === []) {
    // el tercero no es una EPS: rechazar el campo
}
```

La usa la extensión Empleado para el banco y las entidades de seguridad social.


# Contrato ThirdPartyEmailsLinks (`Sodeker\ThirdParties\ThirdParties\Contracts`)

Lectura de `shd_third_party_emails_links` (relación tercero &harr; email &harr; tipo
de email) para otros módulos, sin acoplarse al repositorio del módulo dueño.
Inspirado en el contrato de DataBridge, pero **sin `listing`** (el módulo ES el
listado) y resolviendo contra el Eloquent propio.

Implementación: `Sodeker\ThirdParties\ThirdParties\Application\Services\ListThirdPartyEmailsLinksService`.

## Firma

```php
public function execute(?array $filters = null, bool $matchAny = false): ThirdPartyEmailsLinksListDTO;
```

## Filtros

| Clave | Efecto |
|-------|--------|
| `['columna' => 'valor']` | Filtra por columna (texto = ILIKE; id/uuid/status = exacto) |
| `['columna' => [v1, v2]]` | WHERE IN |
| `search` | Búsqueda global en columnas no exactas |
| `page` + `per_page` | Paginan. **Si faltan, devuelve TODOS sin límite** |

Columnas útiles: `third_party_id`, `email_id`, `email_type_id`, `status`.

`matchAny`: `false` (AND, por defecto) exige todas las columnas; `true` (OR) basta con una.

## Respuesta

`success / data / meta`. Cada fila en `data` con columnas en `camelCase` más el
campo calculado `name`. Con paginación, `meta` incluye `current_page`,
`per_page`, `last_page`.

## Post-filtro (`MatchThirdPartyEmailsLinksRowContract`)

Para obtener UNA fila exacta de la lista (los filtros de texto son parciales):

```php
matchByField(array $rows, string $field, mixed $expectedValue): ?array;
```

## Ejemplos

```php
// Todos los vínculos de correo de un tercero (sin paginar)
$rows = $this->list->execute(['third_party_id' => $thirdPartyId])->getData();

// Filtrado + paginado
$dto = $this->list->execute(['third_party_id' => $id, 'page' => 1, 'per_page' => 15]);

// Una sola fila: listar + post-filtrar exacto
$rows = $this->list->execute(['third_party_id' => $id])->getData();
$row = $this->matchRow->matchByField($rows, 'emailId', $emailId);
```



---

# Contrato ThirdParties — Opciones de terceros (`SearchThirdPartyOptionsContract`)

Terceros como opciones del autocompletar de DOMA (`AutocompleteInput`) o de un select2
remoto: cliente, proveedor, banco, EPS, jefe inmediato… Cualquier módulo que necesite
elegir un tercero lo usa en vez de consultar `shd_third_parties`.

Implementación: `Sodeker\ThirdParties\ThirdParties\Application\Services\SearchThirdPartyOptionsService`.

## Firma

```php
public function search(string $term, ?array $typeCodes = null): array; // list<array{id: int, name: string, identification: string}>
public function byIds(array $ids): array;      // array<int, array{id: int, name: string, identification: string}>
```

## Reglas

- `search` devuelve `[]` con menos de `MIN_CHARS` (2) caracteres y como máximo `LIMIT` (20) terceros.
- Solo terceros activos (`status = '1'`), por número de identificación (prefijo) o nombre.
- `$typeCodes`: códigos de tipo (uno o varios). `null` busca en todos los terceros; una
  lista vacía o códigos que la empresa no tiene no devuelven nada.
- Nunca ofrece los marcadores reservados de la importación (`ReservedThirdPartyIdentification`: «00» y «0000000000»).
- `byIds` devuelve los terceros activos o no: sirve para pintar una opción ya guardada.

## Ruta

`ThirdPartySearchController@search` (`?q=&types[]=CLIENTE&types[]=PROVEEDOR`) responde
`{ success, data: [...] }`. Cada app monta la ruta con su pila y el permiso del módulo que
la usa (Suite: `thirdParties.search`; Iris: `employees.thirdParties.search`).

- `types[]` es opcional (hasta 20 códigos). Cada campo de la vista pide los suyos.
- La ruta puede fijar los tipos que permite con `->defaults('third_party_types', [...])`.
  Con ese límite, sin `types[]` se busca en todos los permitidos y con `types[]` solo en
  los que coinciden: el navegador nunca amplía lo que la ruta permite. Sin límite, la
  ruta busca en lo que pida el navegador.

```php
use Sodeker\ThirdParties\Catalog\Contracts\BaseThirdPartyType;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Controllers\ThirdPartySearchController;

Route::get('/third-parties/search', [ThirdPartySearchController::class, 'search'])
    ->middleware('suite.permission:invoices,view')
    ->defaults('third_party_types', [
        BaseThirdPartyType::Customer->value,
        BaseThirdPartyType::SalesAdvisor->value,
    ])
    ->name('invoices.thirdParties.search');
```

En la vista, la URL de cada campo se arma con `thirdPartySearchUrl` y los códigos de
`BASE_THIRD_PARTY_TYPES` (exportados por `@doma-third-parties`):

```js
import { BASE_THIRD_PARTY_TYPES, thirdPartySearchUrl } from '@doma-third-parties';

const customerUrl = thirdPartySearchUrl(route('invoices.thirdParties.search'), [BASE_THIRD_PARTY_TYPES.CUSTOMER]);
// …/third-parties/search?types[]=CLIENTE
```

## Ejemplo

```php
$options = $this->thirdParties->search('acme', [BaseThirdPartyType::Customer->value]);
$saved = $this->thirdParties->byIds([$bankId, $epsId]);
```

---

# Contratos ThirdParties — Terceros por lotes desde códigos de catálogo

Crean, actualizan y validan terceros enviados con códigos de catálogo (tipo de
identificación, país, responsabilidades O-xx…), con las mismas reglas que el API
de Suite. **Las apps de DOMA los usan en local** (SAT, eConnect, Iris…): no
llaman al API de Suite para crear o actualizar terceros. El API los usa también
(`POST third-parties/store`, `/store/validate`, `/update`, `/update/validate`).

| Contrato | Implementación | Qué hace |
| --- | --- | --- |
| `ValidateThirdPartiesFromCatalogContract` | `ValidateThirdPartiesFromCatalogService` | Valida terceros nuevos sin crearlos |
| `CreateThirdPartiesFromCatalogContract` | `CreateThirdPartiesFromCatalogService` | Crea terceros, todo o nada |
| `ValidateThirdPartiesUpdateFromCatalogContract` | `ValidateThirdPartiesUpdateFromCatalogService` | Valida cambios a terceros existentes sin guardarlos |
| `UpdateThirdPartiesFromCatalogContract` | `UpdateThirdPartiesFromCatalogService` | Actualiza terceros existentes, todo o nada |

## Firmas

```php
// Validar terceros nuevos
public function execute(array $thirdParties, CreationSource $creationSource = CreationSource::Api): array; // {valid, results}

// Crear
public function execute(array $thirdParties, string $actorUuid, CreationSource $creationSource = CreationSource::Api): array;
// {success, created, existing, errors, results}

// Validar actualización
public function execute(array $thirdParties): array; // {valid, results}

// Actualizar
public function execute(array $thirdParties, string $actorUuid): array;
// {success, updated, unchanged, errors, results}
```

- `$thirdParties`: lista de terceros en snake_case, con los mismos campos del API
  y un `ref` opcional para reconocer cada uno en `results`.
- `$actorUuid`: uuid del usuario (`created_by` / `updated_by`, char(26)).
- `results`: un resultado por tercero, en el mismo orden, con `ref`,
  `identification_number`, `status` (`valid`, `invalid`, `existing`, `created`,
  `unchanged`, `changed`, `updated`), `errors` y, al crear, `search_name`. No
  expone ids.

## Reglas

- **Todo o nada:** si un tercero es inválido no se crea ni se actualiza ninguno;
  `success` es `false` y cada error viaja en `results`.
- **Obligatorios:** los define el catálogo de formularios de los tipos de tercero
  de la empresa (`ResolveThirdPartyFormsContract`), no los flags `req_*`.
- **Ya existe:** al crear, un tercero con la misma identificación queda como
  `existing` y no se crea otro.
- **Tipo:** el API (`/store` y `/store/validate`) exige al menos un tipo. La importación
  (`CreationSource::Importado`) lo deja opcional: sin tipo se exigen los obligatorios base
  del tercero; con tipo, también los de los formularios de esos tipos en la empresa. Solo
  en la importación se acepta `status` (`'1'` activo, `'0'` inactivo; por defecto activo).
- **Tipo de persona:** `taxpayer_type` es `PN` o `PJ`; sin él la persona queda
  sin determinar. No se deduce del tipo de identificación.
- **Perfil tributario:** IVA, legislación y responsabilidades se guardan en el
  perfil tributario. Al actualizar, si cambian, se abre una versión vigente desde
  hoy. Las responsabilidades van con el código de la DIAN, `O-xx`: un `0-xx` se
  rechaza. Solo el endpoint heredado `/create` sigue recibiendo `0-xx`.

## Ejemplo

```php
use Sodeker\ThirdParties\ThirdParties\Contracts\CreateThirdPartiesFromCatalogContract;

public function __construct(private CreateThirdPartiesFromCatalogContract $createThirdParties) {}

$result = $this->createThirdParties->execute([
    [
        'ref' => 'fila-12',
        'third_party_types' => ['01'],
        'identification_type' => '31',
        'identification_number' => '900123456',
        'dv' => '8',
        'company_name' => 'Proveedor SAS',
        'taxpayer_type' => 'PJ',
        'country' => '169',
        'region' => '05',
        'city' => '05001',
        'tax_regime_types' => ['O-13'],
    ],
], $actorUuid);

if (! $result['success']) {
    // $result['errors'] y $result['results'][n]['errors']
}
```

## `POST third-parties/create` (obsoleto)

Solo lo usa FileMaker mientras migra a `/store`. Recibe un tercero en
`third_party` y responde como antes, pero valida y guarda con este mismo flujo:
`AdaptLegacyThirdPartyPayloadService` adapta el cuerpo y
`CreateThirdPartyFromCatalogHandler` lo crea con `CreateThirdPartiesFromCatalogHandler`.
Cada respuesta lleva `deprecation` (aviso, reemplazo, datos que cambian y lo que
se adaptó en ese tercero) y las cabeceras `Deprecation` y `Link`. Ninguna app de
DOMA debe usarlo.

---

# Contratos ThirdParties — Adjuntos del tercero

Para los módulos que arman su propia pantalla sobre el backend del paquete (por
ejemplo, un módulo de aliados con el diseño de su app): guardan, listan y quitan la
foto, la firma y los documentos del tercero sin montar el controlador del paquete.
El archivo lo guarda `sodeker/laravel-attachments`; la fila queda en
`shd_third_party_attachments`, compartida por todas las apps de la empresa.

| Contrato | Implementación | Qué hace |
| --- | --- | --- |
| `SaveThirdPartyAttachmentContract` | `SaveThirdPartyAttachmentService` | Guarda un adjunto (documento, foto o firma) |
| `ListThirdPartyAttachmentsContract` | `ListThirdPartyAttachmentsService` | Adjuntos vigentes del tercero, cada uno con la dirección para verlo |
| `DeleteThirdPartyAttachmentContract` | `DeleteThirdPartyAttachmentService` | Quita un adjunto del tercero |

## Firmas

```php
// Guardar
public function execute(SaveThirdPartyAttachmentCommand $command): ThirdPartyAttachmentDTO;

// Listar
/** @return list<ThirdPartyAttachmentDTO> */
public function execute(int $thirdPartyId): array;

// Quitar
public function execute(int $thirdPartyId, string $attachmentUuid): void;
```

`SaveThirdPartyAttachmentCommand`: `thirdPartyId`, `file` (`AttachmentBinary`; en
HTTP lo arma `UploadedFileAttachmentFactory::fromUploadedFile()`), `actorUuid`,
`kind` (`document`, `avatar` o `signature`) y, para documentos, `formCode`,
`categoryCode`, `typeCode`, `description`, `issuedAt` y `expiresAt` (`AAAA-MM-DD`)
e `isPrivate`.

`ThirdPartyAttachmentDTO::toArray()`: `id`, `uuid`, `thirdPartyId`, `kind`,
`formCode`, `categoryCode`, `typeCode`, `description`, `name`, `url`, `size` (MB),
`extension`, `issuedAt`, `expiresAt`, `isPrivate` y `createdAt`.

## Reglas

- **Dónde queda el archivo:** `{ATTACHMENTS_APP_PREFIX}/{empresa}/third_parties/third_party/{tercero}/{documents|avatar|signature}/{ulid}.{ext}`,
  en el destino que la empresa tenga en `tenant_disks` para
  `third_parties.documents`, `third_parties.avatar` o `third_parties.signature`
  (si no tiene, `attachments`, y si tampoco, `ATTACHMENTS_DISK`).
- **Qué se acepta:** el tipo real del contenido y el peso los valida
  `sodeker/laravel-attachments` (`allowed_types`, `max_size_bytes`). La foto y la
  firma, además, solo JPG o PNG (lo valida el request del paquete).
- **Clasificación:** un documento clasificado lleva un tipo del catálogo de los
  formularios que aplican a la empresa; si no, `InvalidThirdPartyAttachmentException`.
- **Foto y firma:** una sola de cada una; guardar otra retira la anterior.
- **Consistencia:** el archivo se escribe fuera de la transacción y la fila dentro;
  si la fila falla, el archivo se borra.
- **Dirección (`url`):** se arma al leer y nunca se guarda. La fila guarda la clave,
  dónde quedó (`storage_location`) y la app que lo escribió (`storage_app`,
  `doma-third-parties.app`). Si otra app lo guardó en su disco local público, la
  dirección es la de esa app (`apps.base_url` + `/storage/`). Los adjuntos
  anteriores guardan su dirección pública y se muestran igual.
- **Quitar:** borrado lógico de la fila; el archivo se conserva.

## Ejemplo

```php
use Sodeker\Attachments\Infrastructure\Http\UploadedFileAttachmentFactory;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\SaveThirdPartyAttachmentCommand;
use Sodeker\ThirdParties\ThirdParties\Contracts\SaveThirdPartyAttachmentContract;

public function __construct(
    private SaveThirdPartyAttachmentContract $attachments,
    private UploadedFileAttachmentFactory $binaries,
) {}

$dto = $this->attachments->execute(new SaveThirdPartyAttachmentCommand(
    thirdPartyId: $thirdPartyId,
    file: $this->binaries->fromUploadedFile($request->file('file')),
    actorUuid: $request->user()->uuid,
    formCode: 'basic',
    categoryCode: 'soportes',
    typeCode: 'documentoIdentidad',
));
```

En el frontend, el paquete exporta `AttachmentsSection` (la sección completa) y las
utilidades (`createThirdPartyAttachmentsState`,
`documentTypeOptions`, `documentFilters`, `pendingAttachmentsIssue`,
`syncThirdPartyAttachments`…), para usarlas tal cual o como base de otro diseño.
Antes de guardar el tercero, la página revisa los documentos por subir con
`attachmentsIssue()` de `ThirdPartyForm` (o con `pendingAttachmentsIssue`): un tipo
que vence exige su fecha de vencimiento.

# Pantallas de un módulo extensión de la app (`ModuleThirdPartyController`)

Crear, guardar, editar, completar y ver el tercero de un módulo extensión que vive en una app,
con la pestaña de su extensión. La app monta las rutas con su pila y su permiso, y fija el
módulo con `->defaults(...)`:

| Default | Obligatorio | Qué es |
| --- | --- | --- |
| `third_party_module` | Sí | Código del módulo. Sus tipos son los que Sódeker le asocia en Tipos Tercero |
| `third_party_views` | Sí | Componentes Inertia de `create`, `edit` y `show` |
| `third_party_form` | No (el del módulo) | Código del formulario de extensión que guarda el módulo |
| `third_party_permission` | No (el del módulo) | Módulo de permisos para habilitar con «Editar» lo que ya tiene el tercero |

| Acción | Qué hace |
| --- | --- |
| `create` · `store` | Página de crear y guardado. Con `id` en la petición se guarda sobre un tercero que ya existe |
| `edit` · `update` | Editar el tercero, o completarlo si aún no está en el módulo |
| `show` | Ficha del tercero con la pestaña de la extensión |
| `identificationSuggestions` · `existing` · `validateIdentification` | Sugerencias por identificación y «Usar tercero» sobre uno que ya existe; `inModule` dice si ya está en el módulo |

Lo propio del módulo lo pone la app con dos puntos de extensión etiquetados en su provider:
`ThirdPartyExtensionSaverContract` (guarda `extensions.<formulario>`) y
`ThirdPartyExtensionViewContract` (`options()` de la pestaña y `state()` de lo guardado; `null`
si el tercero no está en el módulo). La app también enlaza `ModulePermissionGatewayInterface`
con su permiso de Suite: sin él, «Editar» nunca se habilita.

Un tercero que ya está en el módulo no se vuelve a crear: 409 con
`THIRD_PARTY_ALREADY_IN_MODULE`.

# Punto de extensión — Eliminar el tercero (`ThirdPartyExtensionRemovalContract`)

Eliminar un tercero es borrado lógico y solo si nadie lo usa. `DeleteThirdPartyHandler`
lo revisa solo al intentar eliminar, sobre ese tercero, y separa las tablas que apuntan a
`shd_third_parties.id` (las descubre por sus llaves foráneas) en tres grupos:

| Grupo | Tablas | Al eliminar |
|---|---|---|
| Usos | Todo lo que no es del tercero ni de una extensión (comprobantes, saldos, productos, `shd_user_third_parties`, `company`…), más `usage.extra_references` | Una fila vigente lanza `ThirdPartyInUseException` (409 en la web) |
| Propias | Prefijos de `usage.ignored_table_prefixes` (`shd_third_party_`) y la dirección | Se borran lógicamente con él; las tablas sin `deleted_at` (bitácora) se conservan |
| Extensiones | `usage.extension_tables` (`irs_employees`) | Cada extensión responde con este contrato |

## Firma

```php
interface ThirdPartyExtensionRemovalContract
{
    public function isInUse(int $thirdPartyId): bool;
    public function softDelete(int $thirdPartyId, \DateTimeInterface $at): void;
}
```

- `isInUse`: ¿otro registro usa los datos de la extensión de este tercero? Si responde
  `true`, el tercero no se elimina.
- `softDelete`: borra lógicamente la extensión y sus datos propios. Corre en la misma
  transacción y con la misma fecha que el tercero.

## Extensión Empleado

`EmployeeExtensionRemovalService` toma como uso del colaborador todo lo que apunta a
`irs_employees.id` (contratos, nóminas, vacaciones, horas extra, comisiones) y las columnas
sin llave foránea de `usage.employees.extra_references` (novedades, desprendibles, nómina
electrónica). Sus datos propios (`usage.employees.own_tables`: familiares, escolaridad,
adjuntos) no cuentan y se borran con él.

## Una extensión nueva

```php
// Provider del módulo de la extensión
$this->app->tag(MiExtensionRemovalService::class, ThirdPartyExtensionRemovalContract::class);
```

Y su tabla en `doma-third-parties.usage.extension_tables`. Sin eso, su tabla cuenta como uso
y ningún tercero con esa extensión se puede eliminar.
