# sodeker/third-parties-doma

Terceros de DOMA en un solo lugar, frontend y backend: el tercero base (identificación,
contacto, dirección, correos, adjuntos y perfil tributario), los formularios que exige cada tipo
tercero y las extensiones por app (la primera, Empleados de Iris). Suite y las apps hijas usan el
mismo código: una app hija crea y edita terceros en local, sin llamar a la API de Suite (DOMA-183).

- **Frontend:** sin build propio. Composer lo entrega en `vendor/` y cada aplicación compila su
  fuente con su propio Vite, igual que
  [`package-doma-frontend`](https://github.com/Sodeker-SAS/package-doma-frontend) y
  [`package-vue-tables`](https://github.com/Sodeker-SAS/package-vue-tables).
- **Backend:** librería Laravel autodescubierta (`Sodeker\ThirdParties\`), con la misma
  arquitectura modular de las apps. No publica migraciones: el esquema tenant y landlord lo
  administra Suite, y `database/schema/` lo documenta.

El backend se está pasando por fases (ver el plan de DOMA-183): hoy tiene el esqueleto de los
módulos; mientras tanto, las pantallas siguen guardando con el backend de cada aplicación.

## Estructura

```
resources/
├── index.js          punto de entrada público: import { … } from '@doma-third-parties'
├── components/
│   ├── ThirdPartyForm.vue        el formulario (público)
│   ├── ThirdPartyDetail.vue      la ficha (público)
│   ├── layout/                   TabNav (pestañas) y SectionNav (submenú de secciones)
│   ├── sections/                 encabezado con foto, tipos y firma (ThirdPartyFormHeader, ThirdPartyTypesPicker), perfil tributario y adjuntos
│   └── fields/                   campos que usa el formulario: Select2, InputDialingCodes, AddressModal, DateField
├── composables/      useSweetAlert y useFetchPetition, que usan el formulario y sus campos
└── utils/            funciones sin Vue: identificación, régimen tributario, perfil tributario, requisitos por tipo y presentación
src/                  backend (Sodeker\ThirdParties\)
├── DomaThirdPartiesServiceProvider.php   provider raíz (autodescubierto): configuración y módulos
├── Catalog/          formularios de terceros, lo que exige cada tipo y los tipos de cada módulo
├── ThirdParties/     el tercero base
└── Employees/        la extensión de empleado (Iris)
config/doma-third-parties.php   conexiones, disco y rutas que carga cada app
tests/                Pest + testbench (SQLite en memoria)
vite.js               plugin de Vite que conecta el paquete con la app
package.json          solo declara peerDependencies; no se instala
```

Solo lo que exporta `resources/index.js` es público. Las pestañas, los campos de
`components/fields`, los composables y las utilidades son piezas internas: se copiaron de Suite
(2026-11-27) para que el formulario se vea y se comporte igual en cualquier app, sin depender de
la copia de `Select2.vue` o `AddressModal.vue` que tenga cada una.

## Uso desde una aplicación

```js
import { ThirdPartyForm, ThirdPartyDetail } from '@doma-third-parties';
```

Las dos pantallas usan las pestañas de Velzon (`nav-tabs-custom`) dentro de una tarjeta. Los
datos salen del backend de cada app tal como llegan hoy: el paquete no pide endpoints nuevos.

## `ThirdPartyForm`

Una tarjeta con **pestañas arriba**, una por formulario, y a la izquierda de cada pestaña un
**submenú con sus secciones**. Arriba de las pestañas va el **encabezado**, con la misma cara que
el de la ficha: foto, nombre e identificación que se van diligenciando, tipos tercero y firma a
la derecha. Con `v-model:attachments`, la foto se sube o se cambia con el botón de cámara (su
menú permite quitarla) y la firma con su recuadro (debajo, «Quitar»); las dos aceptan soltar la
imagen. Los botones Cancelar y Guardar van debajo de la tarjeta, en la
página. Los adjuntos, los correos y la validación al guardar también son de la página.

| Pestaña | Secciones del submenú |
|---|---|
| Información Básica | Identificación (identificación, nombres o razón social y Estado), Dirección, Contacto (teléfonos y el slot `contact`) y las de `extra-sections` (p. ej. Adjuntos) |
| Perfil Tributario | Datos Tributarios, Responsabilidades e ICA Municipal. Solo si algún tipo elegido tiene asociado el formulario `taxProfile` |
| Una por cada `extension-tabs` | El formulario de extensión de un tipo de tercero, con las secciones que defina su app o módulo |

- **Tipos Tercero, en el encabezado.** Con `editable-types`, los tipos van junto al nombre
  (`ThirdPartyTypesPicker`): una etiqueta por tipo marcado, con su X para quitarlo, y «+ Tipo»,
  que abre la lista de todos los tipos de la empresa con casillas y las pestañas que abre cada
  uno (con buscador desde 7 tipos). Se ven y se cambian desde cualquier pestaña. Los tipos
  deciden qué campos son obligatorios y qué pestañas se abren. **Sin tipos es un tercero base**,
  de uso genérico: se llena Información Básica con las reglas que no dependen del tipo.
- **Marcar y quitar.** Marcar un tipo abre las pestañas que pida (Perfil Tributario o una de
  extensión) o ninguna. Quitarlo cierra las pestañas que ningún otro tipo marcado pide y,
  si cierra alguna, pide confirmación y descarta lo diligenciado en ellas: el perfil tributario
  vuelve a como se abrió el formulario (vacío al crear, el guardado al editar), la extensión
  pierde su estado y los adjuntos nuevos clasificados en esos formularios quedan sin
  clasificar. Lo ya guardado de una extensión no se borra: si el tipo se vuelve a marcar, la
  pestaña abre con eso. En Suite la página pasa todos los tipos; en el módulo de una app hija,
  solo el suyo y `:editable-types="false"`: el tipo es fijo, el encabezado solo lo muestra y se ven
  Información Básica y su extensión.
- **Perfil tributario compartido.** Son datos `shd_*` que usan SAT, eConnect y Fintegra, en su
  propia pestaña. La pestaña aparece solo si algún tipo elegido tiene asociado el formulario
  `taxProfile` (`forms` de cada tipo; ver `third-party-types`): en Suite depende de los tipos
  marcados y en el módulo de una app hija, del tipo del módulo. Tiene tres secciones:
  - *Datos Tributarios*: Tipo Contribuyente (se deriva del tipo de identificación), Régimen
    Renta, Responsabilidad IVA, Impuesto Consumo (se deriva de las responsabilidades 33 y 50),
    Tipo Legislación, Residente Fiscal, Declarante Renta, Opción Art. 383 (solo persona natural),
    actividades CIIU con su fecha de inicio y los datos del formulario RUT.
  - *Responsabilidades*: los códigos RUT con su vigencia efectiva, las habilitaciones especiales
    (IPS, vigilancia, servicios temporales) y las condiciones legales (no contribuyente, exento…)
    con su referencia normativa y vigencia.
  - *ICA Municipal*: por municipio, inscripción, régimen, código de actividad y si es agente
    retenedor o autorretenedor.

  Salen de la hoja Terceros de la matriz de reglas contables (TER-01 a TER-15) y de la propuesta
  de perfil tributario. Son obligatorios solo los que exige algún tipo elegido (IVA,
  responsabilidades y legislación, como antes). **El backend todavía no guarda los campos
  nuevos**: llegan en el payload y Suite los ignora hasta que el backend pase al paquete.
- **Pendientes.** Cada sección cuenta en rojo sus campos de `errors` (`emails` cuenta en
  Contacto) y cada pestaña suma los de sus secciones. Cuando una validación agrega pendientes,
  se abre la primera pestaña y sección que los tenga, así `useFormErrorFocus` encuentra el campo
  visible. Corregir campos no cambia de sección.
- **Abrir una sección desde la página:** `this.$refs.form.showSection('contact')` o
  `showSection('labor', 'employee')` para una de extensión.

### Props

| Prop | Por defecto | Para qué |
|---|---|---|
| `modelValue` (`v-model`) | — | Datos del tercero (ver campos abajo) |
| `third-party-types` | — | Tipos de tercero con sus banderas `req*` (deciden qué campos son obligatorios) y `forms`, los códigos de los formularios que tiene asociados en la empresa (`THIRD_PARTY_FORMS`: `basic`, `taxProfile`). Mientras el backend no mande `forms`, el perfil tributario se toma como asociado si el tipo exige IVA, responsabilidades o legislación |
| `countries`, `regions`, `cities` | — | Catálogos de ubicación. Colombia se reconoce por el código DIAN `169` |
| `identification-types` | — | Tipos de identificación. NIT (`31`), cédula (`13`), pasaporte y extranjero (`41`, `42`) se reconocen por código DIAN |
| `taxpayer-types`, `tax-regime-types`, `legislation-types` | — | Catálogos tributarios |
| `can-edit-identification-data` | `true` | `false` bloquea tipo, número y DV (el tercero tiene cartera o comprobantes) |
| `errors` | `{}` | Campos con error: `{ campo: true }`. El campo se marca en rojo |
| `identification-number-exists` | `false` | Marca el número como repetido |
| `form-locked` | `false` | Bloquea todo el formulario mientras se valida o se guarda |
| `show-status` | `true` | Muestra el switch Estado (Empresa no lo usa) |
| `variant` | `tabs` | `tabs`: tarjeta con pestañas. `sheet`: secciones en filas, título a la izquierda y campos a la derecha, sin tarjeta, como la hoja de Empresa |
| `section-hints` | `{}` | En `sheet`, texto bajo el título de cada sección: `{ identification, location, contact, billing }` |
| `extra-sections` | `[]` | En `tabs`, secciones propias de la página en Información Básica: `[{ key, label, description?, icon?, errors?, warning?, count? }]`. `description` es el texto corto bajo el nombre en el submenú. Con `disabled: true` la página la deshabilita |
| `extension-tabs` | `[]` | En `tabs`, formularios de extensión: `[{ key, label, app?, typeIds, sections: [{ key, label, description?, icon?, errors?, warning?, count? }] }]`. Sin `sections`, la pestaña tiene una sola |
| `editable-types` | `true` | En `tabs`, los tipos se marcan y se quitan en el encabezado. El módulo de una app hija lo pasa en `false`: su tipo es fijo y solo se muestra |

### Campos de `modelValue`

`thirdPartyTypesId`, `identificationTypeId`, `identificationNumber`, `dv`, `issuanceCityId`,
`firstName`, `otherName`, `firstLastName`, `secondLastName`, `companyName`, `fullName`,
`countryId`, `regionId`, `cityId`, `address`, `addressData`, `phoneCode`, `phoneNumber`,
`contactPhoneCode`, `contactPhoneNumber`, `taxpayerTypeId`, `vatResponsibility`,
`taxRegimeTypeId`, `legislationTypeId` y `status`.

Perfil tributario (en `tabs` el formulario agrega los que falten, con
`createTaxProfileDefaults()`): `incomeTaxRegime`, `taxResident`, `incomeTaxFiler`,
`article383Option` (`'1'` sí, `'0'` no, vacío sin dato), `mainEconomicActivity`,
`mainEconomicActivityStartDate`, `secondaryEconomicActivity`,
`secondaryEconomicActivityStartDate`, `otherEconomicActivities` (dos códigos), `rutFormNumber`,
`rutFormConcept`, `rutDocumentDate`, `rutGeneratedDate`, `taxResponsibilityTerms`
(`{ [taxRegimeTypeId]: { startDate, endDate } }`), `specialAuthorizations`, `legalConditions`
(`[{ uid, quality, legalReference, startDate, endDate }]`) e `icaJurisdictions`
(`[{ uid, cityId, registered, registrationNumber, regime, activityCode, withholdingAgent,
selfWithholder }]`). Las fechas van en `AAAA-MM-DD`. Las opciones fijas (régimen de renta,
concepto del RUT, habilitaciones, calidades, régimen ICA) están en
`utils/thirdPartyTaxProfile.js` y pasan a catálogos con el backend.

### Eventos y slots

| Nombre | Tipo | Para qué |
|---|---|---|
| `update:modelValue` | evento | Cambio de los datos |
| `clear-error` | evento (`campo`) | El usuario corrigió un campo: la página quita su error |
| `contact` | slot | Campos de contacto propios de la página, debajo de los teléfonos (p. ej. correos, o página web y correos en Empresa) |
| `section-<clave>` | slot | Contenido de cada sección de `extra-sections` |
| `extension-<pestaña>-<sección>` | slot | Contenido de cada sección de una pestaña de extensión (recibe `tab` y `section`). Sin slot muestra «Sin datos adicionales.» |

Cada campo lleva `data-form-error-anchor="<campo>"` para que la página lleve el foco al primer
error (`useFormErrorFocus` en Suite).

## `ThirdPartyDetail`

La ficha: encabezado con avatar, nombre, identificación, tipo de contribuyente, ciudad, los tipos
de tercero y el estado, y las pestañas Datos Generales y Perfil Tributario, más las de la página.

```vue
<ThirdPartyDetail :third-party="thirdParty" :emails="emailGroups" :extra-tabs="[{ key: 'attachments', label: 'Adjuntos', count: files.length }]">
    <template #actions>…botón Editar…</template>
    <template #tab-attachments>…</template>
</ThirdPartyDetail>
```

| Prop / slot | Para qué |
|---|---|
| `third-party` | El tercero tal como lo entrega el backend (`ThirdPartyDTO::toArray` en Suite) |
| `emails` | Correos agrupados por tipo: `[{ label, emails: [] }]` |
| `extra-tabs` | Pestañas propias de la página: `[{ key, label, icon?, errors?, warning?, count? }]` |
| slot `actions` | Botones del encabezado, junto al estado |
| slot `tab-<clave>` | Contenido de cada pestaña de `extra-tabs` |

Los datos vacíos se muestran como «Sin definir». Perfil Tributario muestra Clasificación,
Actividad Económica y Documento RUT; sin ningún dato tributario muestra «Sin perfil
tributario.». Las listas (vigencias, condiciones legales, ICA) se agregan a la ficha cuando el
backend las entregue.

## Requisitos de la aplicación

- **npm**: `vue`, `sweetalert2`, `leaflet`, `@vue-leaflet/vue-leaflet`, `bootstrap`,
  `flatpickr` y `vue-flatpickr-component` (las `peerDependencies`). Ya están en Suite y en las
  apps hijas.
- **jQuery y select2 globales**: `Select2.vue` usa `window.$` con el plugin registrado. Las apps
  ya lo hacen en `app.js`.
- **Tema Velzon** (Bootstrap 5) e íconos Remix (`ri-*`).
- **Ruta `GET /dialing-codes`** en la app: de ahí salen los indicativos telefónicos. Suite la
  tiene en el módulo `DialingCodes`.

## Probar sin publicar

### Conectar una aplicación (una sola vez)

**1. `vite.config.js`** — registrar el plugin con la misma función `sodekerPackage` de los otros
paquetes:

```js
// doma-third-parties: formulario de terceros.
const domaThirdParties = await sodekerPackage(process.env.DOMA_THIRD_PARTIES_PATH, 'vendor/sodeker/third-parties-doma');

// …y en plugins: [laravel(…), vue(…), domaFrontend(), vueTables(), domaThirdParties()]
```

**2. `docker-compose.yml`** — montar el paquete en el servicio `node` y pasarle la variable:

```yaml
    volumes:
      - ../package-doma-third-parties:/var/package-doma-third-parties:ro
    environment:
      - DOMA_THIRD_PARTIES_PATH=${DOMA_THIRD_PARTIES_PATH:-}
```

La ruta `/var/package-doma-third-parties` no es arbitraria: la app vive en `/var/www`, así que
`../package-doma-third-parties` desde ahí es `/var/package-doma-third-parties`.

**3. `.env`** — usar la copia local mientras se desarrolla:

```
DOMA_THIRD_PARTIES_PATH=../package-doma-third-parties
```

**4. Recrear el contenedor** — los volúmenes y las variables solo se aplican al crearlo:

```bash
docker compose up -d --no-deps --force-recreate node
```

**5. `jsconfig.json`** (opcional) — para que el editor resuelva `@doma-third-parties`:

```json
"@doma-third-parties": ["../package-doma-third-parties/resources/index.js", "vendor/sodeker/third-parties-doma/resources/index.js"],
"@doma-third-parties/*": ["../package-doma-third-parties/resources/*", "vendor/sodeker/third-parties-doma/resources/*"]
```

**6. Backend (PHP)** — declarar el repositorio `path`, requerir el paquete y montarlo en los
servicios `php` y `queue` (en `php` con escritura, para instalar sus dependencias de prueba):

```json
"repositories": [
    { "type": "path", "url": "../package-doma-third-parties", "options": { "symlink": true } }
],
"require": { "sodeker/third-parties-doma": "*@dev" }
```

```yaml
  php:
    volumes:
      - ../package-doma-third-parties:/var/package-doma-third-parties
  queue:
    volumes:
      - ../package-doma-third-parties:/var/package-doma-third-parties:ro
```

```bash
docker compose up -d php queue
docker compose exec php composer update sodeker/third-parties-doma --no-scripts
```

`vendor/sodeker/third-parties-doma` queda como enlace a `../../../package-doma-third-parties`,
que resuelve igual en el contenedor (`/var/package-doma-third-parties`) y en el equipo. Revisar
que el diff de `composer.lock` solo toque el paquete y el `content-hash`. Si Composer falla con
«Host key verification failed», el contenedor recreado perdió su `known_hosts`: copiar las
llaves de GitHub que ya confía el equipo
(`grep "^github.com" ~/.ssh/known_hosts | docker exec -i laravel_app_suite sh -c 'cat >> /root/.ssh/known_hosts'`).

**Pruebas del paquete:**

```bash
docker exec -w /var/package-doma-third-parties laravel_app_suite composer install --no-scripts
docker exec -w /var/package-doma-third-parties laravel_app_suite ./vendor/bin/pest
```

**Verificación:** el log de Vite debe decir qué copia usa.

```bash
docker logs node_suite 2>&1 | grep doma-third-parties
```

```
doma-third-parties: usando la copia local /var/package-doma-third-parties
```

### Reglas del modo local

- **Dependencias npm.** Todo paquete npm que importe el formulario se declara en
  `peerDependencies` y debe estar en el `package.json` de cada app. En modo local se resuelve
  siempre desde `node_modules` de la app: si allí no está, falla en local igual que fallaría en
  producción.
- **Cambios en `vite.js` o `package.json` del paquete** exigen reiniciar el contenedor:
  `docker restart node_suite`. El resto de archivos se refleja al guardar.
- **Nada que importe `@doma-third-parties` llega a `develop`** antes de que el paquete tenga un
  tag y la app lo instale por Composer: en el servidor no existe `../package-doma-third-parties`.
- **`vite build` con la copia local** muestra un aviso: esa build lleva código sin publicar.

## Publicar una versión

1. Registrar los cambios en `CHANGELOG.md` y crear el tag (`v0.x.y` mientras se define el diseño)
   sobre `main`, como en `package-doma-frontend`.
2. En cada app, declarar el repositorio e instalar:

   ```json
   "repositories": [
       { "type": "vcs", "url": "git@github.com:Sodeker-SAS/package-third-parties-doma.git", "no-api": true }
   ]
   ```

   ```bash
   docker compose exec php composer require sodeker/third-parties-doma:^0.0
   ```

3. Quitar `DOMA_THIRD_PARTIES_PATH` del `.env` (o dejarla vacía) para que Vite use la versión
   de `vendor/`, y reiniciar el servicio `node`.
4. Quitar el repositorio `path`, los montajes del paquete en `php` y `queue`, y cambiar
   `*@dev` por la versión publicada.

## Convenciones

- Vue 3 en JavaScript, como en las apps.
- Estilos de cada componente en `<style scoped>`. **Ningún color fijo**: todo sale de las
  variables del tema del proyecto (`--vz-*` de Velzon), y el radio es
  `var(--vz-border-radius, 0.25rem)`. `Select2.vue` y `useSweetAlert.js` llegaron de Suite con
  colores fijos: se pasan a variables del tema cuando se ajusten.
- Rótulos directos, sin conectores.
- Ningún import con `@/`: ese alias apunta a `resources/js` de la app que compila y el paquete
  no puede depender de cómo está organizada cada una. Dentro del paquete, rutas relativas.
- Cada componente o utilidad pública se exporta en `resources/index.js`.
- **PHP:** las reglas de arquitectura de las apps (`REGLAS_ARQUITECTURA.md`):
  `declare(strict_types=1)`, clases `final`, capas Domain / Application / Infrastructure por
  módulo, un provider por módulo registrado desde el provider raíz, y nada de `env()` fuera de
  `config/`. Los modelos usan las conexiones de `config('doma-third-parties.connections')`.
- Código, comentarios y documentación en español.
