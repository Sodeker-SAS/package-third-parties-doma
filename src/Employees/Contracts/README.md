# Contratos Employees (`Sodeker\ThirdParties\Employees\Contracts`)

Extensión Empleado del tercero (`irs_employees`): el módulo Colaboradores de Iris y el
formulario de terceros de Suite la leen y la guardan con el paquete. El tipo del módulo es
`EMPLEADO`, que el formulario Colaborador declara en `base_types`: el seeder de Suite lo
liga al módulo `employees`.

Cada entidad del colaborador lista y acepta solo terceros de su tipo base, con los códigos
de `EmployeeEntityThirdPartyType` (`BANCO`, `EPS`, `ARL`, `AFP`, `CCF`, `CESANTIAS`). Son los
únicos tipos que el paquete conoce: si una entidad nueva necesita otro tipo, se agrega aquí
y en la lista de tipos base de Suite.

| Contrato | Firma | Para qué |
| --- | --- | --- |
| `GetEmployeeExtensionContract` | `execute(int $thirdPartyId): ?EmployeeExtensionDTO` | Ficha y formulario de la extensión, o `null` si el tercero no es colaborador |
| `ListEmployeeOptionsContract` | `execute(): array` | Opciones del formulario: géneros, tipos de sangre, tipos de cuenta, tipos de cotizante, niveles ARL y parentescos |
| `SyncEmployeeUserContract` | `sync(int $thirdPartyId, string $actorUuid): void` | Puerto que implementa cada app con su servicio de usuarios. Se llama después de guardar; su fallo no revierte nada. Sin implementación queda `NullSyncEmployeeUserService` |

## Reglas al guardar

La extensión se guarda con el tercero (punto de extensión `ThirdPartyExtensionSaverContract`).
Si no se puede, lanza `InvalidEmployeeExtensionException` y responde **422** con el mensaje de
cada campo en `errors['extensions.employees.<campo>']` (`error_code`
`EMPLOYEE_EXTENSION_INVALID`). El provider del módulo registra esa respuesta en todas las apps.

- Faltan obligatorios del catálogo: «Campo obligatorio.».
- El banco y las entidades deben ser terceros de su tipo base: `bankId` → `BANCO`,
  `epsId` → `EPS`, `arlId` → `ARL`, `afpId` → `AFP`, `ccfId` → `CCF`, `layoffId` →
  `CESANTIAS` («Debe ser un tercero de tipo EPS.»). En la vista, cada campo busca solo
  terceros de su tipo.

## Al eliminar el tercero

`EmployeeExtensionRemovalService` (`ThirdPartyExtensionRemovalContract`) impide eliminar el
tercero si algo usa al colaborador: contratos, nóminas, vacaciones, horas extra, comisiones,
novedades, desprendibles o nómina electrónica. Si nada lo usa, lo borra lógicamente con sus
familiares, su escolaridad y sus adjuntos, en la transacción del tercero. Las tablas se
configuran en `doma-third-parties.usage.employees`.

## Ejemplo

```php
use Sodeker\ThirdParties\Employees\Contracts\GetEmployeeExtensionContract;

public function __construct(private GetEmployeeExtensionContract $employees) {}

$employee = $this->employees->execute($thirdPartyId); // null si no es colaborador
```
