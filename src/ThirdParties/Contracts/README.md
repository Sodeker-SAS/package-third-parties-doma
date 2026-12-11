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
| `third_party_type_id` | `int` o `array<int>`: filtra los terceros que tengan vínculo (activo) a **alguno** de esos tipos en `shd_third_party_type_links` |
| `include_change_history` | Si falta, `change_history` no participa como filtro |
| `page` + `per_page` | Paginan. **Si faltan, devuelve TODOS sin límite** |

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

// Filtrar por uno o varios tipos de tercero
$rows = $this->list->execute(['third_party_type_id' => [2, 5]])->getData();
```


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

Terceros como opciones del autocompletar de DOMA (`AutocompleteInput`): banco,
entidades de seguridad social, jefe inmediato… Cualquier módulo que necesite elegir
un tercero lo usa en vez de consultar `shd_third_parties`.

Implementación: `Sodeker\ThirdParties\ThirdParties\Application\Services\SearchThirdPartyOptionsService`.

## Firma

```php
public function search(string $term): array;   // list<array{id: int, name: string, identification: string}>
public function byIds(array $ids): array;      // array<int, array{id: int, name: string, identification: string}>
```

## Reglas

- `search` devuelve `[]` con menos de `MIN_CHARS` (2) caracteres y como máximo `LIMIT` (20) terceros.
- Solo terceros activos (`status = '1'`), por número de identificación (prefijo) o nombre.
- Nunca ofrece los marcadores reservados de la importación (`ReservedThirdPartyIdentification`: «00» y «0000000000»).
- `byIds` devuelve los terceros activos o no: sirve para pintar una opción ya guardada.

## Ruta

`ThirdPartySearchController@search` (`?q=`) responde `{ success, data: [...] }`. Cada app
monta la ruta con su pila y el permiso del módulo que la usa (Suite:
`thirdParties.search`; Iris: `employees.thirdParties.search`).

## Ejemplo

```php
$options = $this->thirdParties->search('banco');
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
public function execute(array $thirdParties): array; // {valid, results}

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
