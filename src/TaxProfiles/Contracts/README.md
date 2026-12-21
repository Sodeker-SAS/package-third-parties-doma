# Contratos TaxProfiles (`Sodeker\ThirdParties\TaxProfiles\Contracts`)

Perfil tributario del tercero: versión nacional con vigencia (IVA, legislación,
responsabilidades O-xx), actividades CIIU, condiciones especiales y perfiles municipales
(ICA). Las apps lo leen y lo guardan con estos contratos; no consultan
`shd_third_party_tax_*` por su cuenta.

| Contrato | Firma | Para qué |
| --- | --- | --- |
| `GetThirdPartyTaxProfileContract` | `execute(int $thirdPartyId): ThirdPartyTaxProfileDTO` | Perfil para el formulario y la ficha, con historial y bitácora |
| `ResolveThirdPartyTaxProfileAtDateContract` | `execute(int $thirdPartyId, \DateTimeInterface $date): TaxProfileAtDateDTO` | Perfil vigente a una fecha, con `missing` (atributos decisivos sin determinar). No asigna tarifas, retenciones ni cuentas |
| `ListTaxProfileOptionsContract` | `execute(): array` | Opciones de las pantallas: estados, residencia, IVA, concepto RUT, clases de actividad, condiciones, regímenes ICA, origen de responsabilidades e incompatibilidades |
| `SaveThirdPartyTaxProfileContract` | `save(int $thirdPartyId, ThirdPartyTaxProfileInputDTO $input, string $actorUuid, bool $canEditAdvanced = false): void` | Guarda la versión nacional, responsabilidades y actividades; con `canEditAdvanced`, también el bloque avanzado |

## Reglas

- Si cambian IVA, legislación o responsabilidades, se abre una versión vigente desde hoy; la
  anterior queda en el historial.
- Las responsabilidades van con el código de la DIAN, `O-xx`.
- `SaveThirdPartyTaxProfileContract` lanza `InvalidTaxProfileException` si el perfil no es
  válido: «Vigente desde» futura, responsabilidades con vigencias que se cruzan o que no existen
  en el catálogo, códigos CIIU inexistentes o de otro largo, o más de una actividad principal
  vigente. Cada app la responde con su manejador.

## Ejemplo

```php
use Sodeker\ThirdParties\TaxProfiles\Contracts\ResolveThirdPartyTaxProfileAtDateContract;

public function __construct(private ResolveThirdPartyTaxProfileAtDateContract $taxProfiles) {}

$profile = $this->taxProfiles->execute($thirdPartyId, new \DateTimeImmutable('2026-12-21'));
```
