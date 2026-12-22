# Contratos Catalog (`Sodeker\ThirdParties\Catalog\Contracts`)

Catálogo de tipos tercero y de sus formularios. El catálogo lo administra Sódeker en
Tipos Tercero (Suite); las apps lo leen con estos contratos y nunca consultan
`shd_third_party_types*` por su cuenta (DEP-36).

## Tipos base (`BaseThirdPartyType`)

Enum con los tipos que existen en **todas** las empresas con el mismo código. Los crea el
seeder `ThirdPartyTypesSeeder` de Suite (al provisionar una empresa y en la migración que
pasa las existentes a esta definición). Un tipo base no se borra, no se inactiva y no cambia
de código: filtrar por su código siempre funciona.

| Caso | Código | Nombre inicial | Módulo y formulario del seeder |
| --- | --- | --- | --- |
| `Customer` | `CLIENTE` | Cliente | — |
| `Supplier` | `PROVEEDOR` | Proveedor | — |
| `Employee` | `EMPLEADO` | Empleado | `employees` (Colaboradores, Iris) |
| `SalesAdvisor` | `COMERCIAL` | Asesor Comercial | — |
| `RelatedParty` | `PARTE_RELACIONADA` | Parte Relacionada | — |
| `Bank` | `BANCO` | Banco | — |
| `Eps` | `EPS` | EPS | — |
| `Arl` | `ARL` | ARL | — |
| `Afp` | `AFP` | AFP | — |
| `Ccf` | `CCF` | CCF | — |
| `Severance` | `CESANTIAS` | Cesantías | — |
| `Driver` | `CONDUCTOR` | Conductor | — |
| `Promoter` | `PROMOTOR` | Promotor | — |
| `RealEstate` | `INMOB` | Inmobiliaria | — |
| `Owner` | `PROPIETARIO` | Propietario | — |

```php
BaseThirdPartyType::Customer->value;        // 'CLIENTE'
BaseThirdPartyType::fromCode(' cliente ');  // Customer (sin importar mayúsculas ni espacios)
BaseThirdPartyType::codes();                // los 15 códigos
BaseThirdPartyType::Employee->extension();  // ['module' => 'employees', 'form' => 'employees']
```

- El nombre es el inicial: Sódeker lo puede cambiar en cada empresa; el código no.
- Sódeker les configura formularios y obligatorios y les puede sumar módulos. El módulo que
  trae del seeder (`extension()`) no se le quita.
- En el frontend, los mismos códigos están en `BASE_THIRD_PARTY_TYPES`
  (`resources/utils/baseThirdPartyTypes.js`, exportado por `@doma-third-parties`).
- Un tipo base nuevo: se agrega al enum y a `BASE_THIRD_PARTY_TYPES`, y Suite crea una
  migración tenant que vuelve a correr el seeder.
- Para listar terceros de un tipo se usa `ListThirdPartiesContract` con
  `third_party_type_code`, y para el autocompletar `SearchThirdPartyOptionsContract` con
  `$typeCodes` (README de `ThirdParties/Contracts`).

## Contratos

| Contrato | Firma | Para qué |
| --- | --- | --- |
| `ListThirdPartyTypesWithFormsContract` | `execute(bool $onlyActive = true): list<ThirdPartyTypeDTO>` | Tipos de la empresa con sus módulos, formularios y campos obligatorios. Lo usa el formulario de terceros para abrir pestañas y marcar obligatorios |
| `ListThirdPartyTypesForModuleContract` | `execute(string $moduleCode): list<int>` | Ids de los tipos activos que Sódeker asoció a un módulo extensión. Sin ninguno, el módulo no puede crear terceros |
| `ResolveThirdPartyFormsContract` | `forTypes(array $typeIds)` · `forTypeCodes(array $typeCodes)`: `ResolvedThirdPartyFormsDTO` | Formularios y obligatorios de un tercero según sus tipos (unión). Sin tipos, solo los formularios `core` y sin obligatorios |
| `ListApplicableThirdPartyFormsContract` | `execute(): list<ThirdPartyFormDTO>` | Formularios del catálogo con los campos que la empresa puede usar (sin los de apps que no tiene contratadas) |
| `ListContractedAppsContract` | `execute(): list<string>` | Slugs de las apps contratadas por la empresa, Suite incluida |
| `ThirdPartyFieldDataContract` | `key(): string` · `exists(): bool` | Punto de extensión: confirma si la empresa tiene los datos que pide un campo (`requires_data`). Lo implementa el módulo dueño del dato con `tag(..., ThirdPartyFieldDataContract::class)` |

`ThirdPartyTypeDTO::toArray()`: `id`, `code`, `description`, `active`, `forms`,
`requiredFields`, `modules` e `isBase`. El tipo «Sin Asignar» (`00`) ya no existe: un tercero
puede no tener tipo.

## Ejemplo

```php
use Sodeker\ThirdParties\Catalog\Contracts\BaseThirdPartyType;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveThirdPartyFormsContract;

public function __construct(private ResolveThirdPartyFormsContract $forms) {}

$resolved = $this->forms->forTypeCodes([BaseThirdPartyType::Supplier->value]);
```
