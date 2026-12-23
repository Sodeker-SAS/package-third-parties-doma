# Contratos Catalog (`Sodeker\ThirdParties\Catalog\Contracts`)

Catálogo de tipos tercero y de sus formularios. El catálogo lo administra Sódeker en
Tipos Tercero (Suite); las apps lo leen con estos contratos y nunca consultan
`shd_third_party_types*` por su cuenta (DEP-36).

## Tipos base

Son los tipos que el sistema necesita en **todas** las empresas, con el mismo código, para
filtrar terceros por tipo (`CLIENTE`, `PROVEEDOR`, `EMPLEADO`, `CONDUCTOR`…). La lista es de
Suite: la constante `BASE_TYPES` de su `ThirdPartyTypesSeeder`
(`database/seeders/tenant/shared/`). El seeder los crea en cada empresa y
`tenant:migrate-all` lo corre en cada despliegue, así que un tipo base nuevo solo se agrega
en esa lista: el paquete no cambia ni sube de versión.

- Nacen activos y sin formularios ni obligatorios: Sódeker se los asigna en Tipos Tercero de
  cada empresa.
- No se borran ni cambian de código. Sí se pueden inactivar: un tipo inactivo no se asigna a
  terceros nuevos, pero los que ya lo tienen siguen igual (listados, buscadores y
  formularios). Lo hace cumplir el paquete al guardar (`InactiveThirdPartyTypeException`,
  422 con el mensaje en `thirdPartyTypesId`).
- `isBase` del DTO dice si un tipo es base; sale de la columna `is_base` de la empresa.
- El tipo de un módulo extensión nace ligado a su módulo y a su formulario. Lo declara el
  formulario con `module` y `base_types` (Colaborador: `EMPLEADO` → `employees`; los de las
  apps, en `doma-third-parties.app_forms`). `ResolveBaseThirdPartyTypeExtensionsContract`
  devuelve esas ligas y el seeder de Suite valida que cada código esté en su lista.

**¿Cuándo cambia el paquete por un tipo?** Solo si un componente del paquete filtra por él.
Hoy son las entidades del formulario Colaborador (`BANCO`, `EPS`, `ARL`, `AFP`, `CCF` y
`CESANTIAS`), en `Employees\Contracts\EmployeeEntityThirdPartyType`. Una app que filtra por un
tipo declara el código en su propio módulo y lo pasa al listado o al buscador
(`third_party_type_code`, `?types[]=`).

## Formularios de una app (`app_forms`)

Un módulo extensión que vive en una app (no en el paquete) declara su formulario en un
archivo con el mismo formato de `resources/forms/*.php` y lo suma al catálogo en
`config/doma-third-parties.php` de la app:

```php
'app_forms' => [
    app_path('Modules/<Modulo>/Infrastructure/ThirdParties/<formulario>.php'),
],
```

Suite versiona una copia de cada uno en `database/third-party-forms/<app>/<formulario>.php` y
los suma igual: con eso Sódeker los liga a los tipos y marca sus obligatorios en Tipos Tercero.
Las dos copias deben ser iguales.

Además de `code`, `name`, `kind` (`extension`), `sort_order`, `requires_app`, `fields` y
`document_categories`, el archivo puede llevar:

| Clave | Qué hace |
| --- | --- |
| `module` | Código del módulo que guarda el formulario (el del catálogo de permisos) |
| `base_types` | Tipos base que nacen ligados a ese módulo y a este formulario en todas las empresas (los liga el seeder de Suite y Sódeker no se los puede quitar). Un tipo base va en una sola extensión |

## Contratos

| Contrato | Firma | Para qué |
| --- | --- | --- |
| `ListThirdPartyTypesWithFormsContract` | `execute(bool $onlyActive = true): list<ThirdPartyTypeDTO>` | Tipos de la empresa con sus módulos, formularios y campos obligatorios. Lo usa el formulario de terceros para abrir pestañas y marcar obligatorios; las pantallas del paquete piden también los inactivos (`onlyActive: false`) para que quien ya los tiene conserve sus pestañas |
| `ListThirdPartyTypesForModuleContract` | `execute(string $moduleCode, bool $onlyActive = true): list<int>` | Ids de los tipos que Sódeker asoció a un módulo extensión. Para crear, solo los activos (sin ninguno, el módulo no puede crear terceros); para listar o editar los que ya existen, también los inactivos (`onlyActive: false`) |
| `ResolveThirdPartyFormsContract` | `forTypes(array $typeIds)` · `forTypeCodes(array $typeCodes)`: `ResolvedThirdPartyFormsDTO` | Formularios y obligatorios de un tercero según sus tipos (unión). Sin tipos, solo los formularios `core` y sin obligatorios |
| `ListApplicableThirdPartyFormsContract` | `execute(): list<ThirdPartyFormDTO>` | Formularios del catálogo con los campos que la empresa puede usar (sin los de apps que no tiene contratadas) |
| `ListContractedAppsContract` | `execute(): list<string>` | Slugs de las apps contratadas por la empresa, Suite incluida |
| `ResolveBaseThirdPartyTypeExtensionsContract` | `all(): array<string, array{module, form}>` · `forCode(string $code): ?array{module, form}` | Módulo extensión y formulario con que nace cada tipo base: los que declara cada formulario de extensión con `module` y `base_types` (el Colaborador del paquete y los de las apps). Lo usa Suite en su seeder y en Tipos Tercero. Lanza `InvalidThirdPartyFormCatalogException` si un formulario liga un tipo que no es base, no dice su módulo o liga un tipo que ya tiene extensión |
| `ThirdPartyFieldDataContract` | `key(): string` · `exists(): bool` | Punto de extensión: confirma si la empresa tiene los datos que pide un campo (`requires_data`). Lo implementa el módulo dueño del dato con `tag(..., ThirdPartyFieldDataContract::class)` |

`ThirdPartyTypeDTO::toArray()`: `id`, `code`, `description`, `active`, `forms`,
`requiredFields`, `modules` e `isBase`. El tipo «Sin Asignar» (`00`) ya no existe: un tercero
puede no tener tipo.

## Ejemplo

```php
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;

public function __construct(private ResolveThirdPartyFormsContract $forms) {}

$resolved = $this->forms->forTypeCodes(['PROVEEDOR']);
```
