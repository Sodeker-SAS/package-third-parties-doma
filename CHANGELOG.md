# Changelog

Cambios de `sodeker/third-parties-doma`. Las versiones siguen [SemVer](https://semver.org/lang/es/):
mientras el diseño se define van en `0.x`, y un cambio que obliga a ajustar las apps sube el
número del medio.

## [Sin publicar]

No obliga a ajustar las apps: `ThirdPartyForm` recibe los mismos props y emite los mismos
eventos. Para llevar los botones arriba, cada app los pasa al slot `actions`.

### Cambiado

- **Diseño del formulario (`variant` `tabs`)**: dos columnas. A la izquierda, fija al
  desplazarse, la tarjeta del perfil (foto, nombre, identificación y tipos), el menú y la
  firma abajo. El menú (`FormNav`) reemplaza las pestañas y el submenú: un grupo por pestaña
  que se pliega, con sus secciones debajo en árbol, la cantidad de campos por llenar (roja con
  errores, amarilla con pendientes) y un visto verde en las obligatorias completas. A la
  derecha, la sección abierta con su título y un pie con lo que falta en ella y Anterior /
  Siguiente, que recorren todas las secciones. La variante `sheet` y la ficha no cambian.
- **Ficha (`ThirdPartyDetail`)**: el mismo diseño del formulario. Columna lateral fija con el
  perfil (foto con su estado en la píldora, nombre, identificación, tipos), el menú de
  secciones y la firma (solo para ver, con Fancybox); a la derecha el grupo abierto con todas
  sus secciones en bloques (título con ícono arriba y los datos en fila debajo, con el rótulo arriba; botón de copiar en número, dirección, teléfonos, correos y cuenta), los botones
  de la página (slot `actions`) y el grupo anterior / siguiente. El menú lleva al bloque y
  marca el que se ve al desplazarse. Correos,
  responsabilidades, actividades, condiciones, perfiles municipales, historial, entidades y
  familiares van en grillas como las del formulario. Mismos props; `extraTabs` va en un grupo
  «Más» y `showTab()` acepta los nombres anteriores. Adjuntos (en Información Básica) y
  Familiares (en Colaborador) siguen en el menú en su grupo, pero se ven aparte, con la lista del formulario a todo el alto y la
  acción de descargar (`AttachmentsSection` recibe `downloadable`). En la lista de adjuntos, «Ver» y la
  miniatura abren las imágenes con Fancybox (en galería con las demás); otro archivo, en una
  pestaña nueva. `EmployeeExtensionDetail` recibe
  `section` (sin él pinta todo, como antes) y `ThirdPartyFormHeader`, `readonly`.
- **Slot `actions`**: los botones de la página (Cancelar, Guardar) van arriba, a la derecha
  del título de la sección, que queda fijo al desplazarse. Opcional: sin él, la página sigue
  poniendo sus botones donde quiera.
- Una sección de extensión puede declarar `required: true` (Datos Personales del
  colaborador) para llevar el visto de completa.
- **Foto y firma**: el clic en ellas las abre en grande con Fancybox, como los adjuntos de
  Iris; la firma tiene debajo los botones «Cambiar» y «Quitar» (neutros; al pasar el mouse toman el color de su acción). Bajo el nombre va solo el número de
  identificación, y sin nombre se ve «—».
- **Adjuntos vacíos**: en `tabs` la zona de carga ocupa toda la tarjeta, con el texto
  centrado a lo alto y a lo ancho.
  Con documentos, la lista crece hasta el borde de la tarjeta y desde ahí se desplaza, con la
  cabecera fija y «Subir archivos» siempre a la vista; los que se suben se llevan a la vista.
- **Familiares vacío**: igual que Adjuntos, «Sin familiares registrados» y «Agregar familiar»
  quedan centrados en toda la tarjeta.
  Con familiares, la lista se desplaza al llegar al borde de la tarjeta, como la de Adjuntos.

- **Correos (`ThirdPartyEmailsField`)**: grilla como las de la ficha del empleado en Iris
  (cabecera con título y contador, «Agregar correo» al pie; columnas Correo electrónico, Categorías
  y Acciones; los campos llenan la celda). Props nuevos opcionales: `title` (por defecto
  «Correos»), `required` (asterisco en el título) y `flush` (a ras de la tarjeta de la sección). Se ve así también en Empresa (Suite).

- **Documentos (`AttachmentsSection`)**: la misma grilla que los correos. «Subir
  archivos» al pie (también se sueltan sobre la grilla; sin documentos, la grilla es la zona de
  carga) y el contador en el encabezado Archivo; columnas #, Archivo,
  Clasificación, Detalle y Acciones; si la clasificación vence, las fechas van en una
  sub-fila. Desde cinco, los filtros van en una fila y lo que no cabe en «··· +N». En la ficha (`readonly`) se ve
  la misma tabla en texto. Prop nuevo opcional `flush`; el formulario lo usa.
  Ya no se marca un documento como privado al subirlo (sale el candado de las acciones).
  Props nuevos `accept` (extensiones) y `maxSizeMb`: filtran el selector y lo que se suelta, y
  lo rechazado se avisa por nombre. `ThirdPartyForm` los recibe como `attachmentAccept`,
  `attachmentMaxSizeMb` y `attachmentHint`.
- Los estilos de la grilla viven en `resources/components/grid.css`, compartido por
  correos y documentos.

- **Correo Nómina del colaborador**: usa el mismo buscador que los correos de Contacto (elige
  uno existente o crea uno nuevo) si la app pasa `urls.emails` a la extensión; sin esa ruta,
  sigue el campo de texto. La sugerencia y el avatar de los correos viven en
  `utils/thirdPartyEmails.js`.
- `DateField` marca en rojo el input visible (el `altInput` de flatpickr) cuando `invalid`
  cambia después de montarse.

- **Tipos tercero del perfil (`ThirdPartyTypesPicker`)**: las etiquetas van en una sola fila
  junto a «+ Tipo»; las que no caben se agrupan en «··· +N», que abre un recuadro con ellas
  (cada una con su X). El selector de tipos ya no queda tapado por la tarjeta de la sección.

- **Formulario Colaborador**: nuevo campo de catálogo `affiliationDateArl` (Fecha Afiliación
  ARL). El tipo tercero puede marcarlo obligatorio; el formulario lo pide con asterisco y borde
  rojo, y cuenta en los pendientes de Entidades.

- **Entidades del colaborador**: la tabla de seguridad social (EPS, AFP, CCF, Cesantías) usa la
  misma grilla que correos y documentos, a ras de la tarjeta. `grid.css` ahora también ajusta
  el buscador de terceros (`AutocompleteInput`) y `DateField` dentro de la celda.

- **Familiares del colaborador**: lista en la misma grilla (familiar, parentesco y teléfono) con
  «+ Agregar familiar» al pie. Al hacer clic en uno se consulta en un modal de Bootstrap con todos
  sus datos y desde ahí se edita; crear y editar exigen identificación, nombre y parentesco.

- **Estado del tercero (`tabs`)**: sale de Identificación y pasa a una píldora sobre el borde
  inferior de la foto («Activo» en verde, «Inactivo» en gris), que se toca para cambiarlo; la
  cámara pasa a la esquina superior derecha. `ThirdPartyFormHeader`
  recibe `status` y `statusDisabled` y emite `update:status`. La variante `sheet` conserva su
  interruptor.
- **Altura del formulario**: en escritorio, la columna del perfil y la sección miden lo que queda
  de pantalla desde donde empieza el formulario (se mide al montar y al cambiar la ventana, con
  mínimo de 22rem): todo se ve sin desplazarse y el pie queda siempre abajo.
- **Textos de Identificación**: etiquetas en tipo oración («Tipo de identificación», «Lugar de
  expedición»…) y sin los «Ingrese …» que repetían la etiqueta (prueba antes de llevarlo al
  resto del formulario).

- **Ubicación**: con Departamento y Ciudad deshabilitados, una línea dice por qué (falta el país,
  o el país no es Colombia).
- **Avance del formulario**: en la cabecera de la sección, el porcentaje de campos obligatorios
  llenos en todo el formulario (los que aplican según tipo de identificación, país y tipos de
  tercero), con una barra. Ocupa el lugar del botón de guardar: el slot `actions` recibe
  `complete` (y `completion`) para que la página muestre su botón solo al completar; al llegar al
  100% la barra se va.
- **Perfil vacío**: prop `newRecordLabel` (por defecto «Nuevo tercero») para el nombre mientras no
  se ha escrito ninguno; Iris pasa «Nuevo colaborador».

- **Correos**: en una tarjeta de alto fijo (formulario `tabs`), la tabla crece hasta el borde de
  la tarjeta y desde ahí se desplaza por dentro; sin alto fijo, sigue el límite de 8 filas.
- Nombres y apellidos con texto de ayuda de ejemplo («Ej. Juan», «Ej. Pérez»…).

### Dependencias

- `@fancyapps/ui` ^6 pasa a ser dependencia compartida (`peerDependencies`). Iris y Suite ya
  la tienen; tras actualizar el paquete hay que reiniciar Vite.

### Quitado

- `SectionNav`, pieza interna que reemplazó `FormNav`.

### Corregido

- **Dirección**: en el modal, la ciudad elegida mostraba su id en vez del nombre (las ciudades traen el nombre en `description`).

## [0.6.0] - 2026-12-23

Obliga a ajustar las apps que usaban `BaseThirdPartyType` o `BASE_THIRD_PARTY_TYPES` (hoy
Suite e Iris).

### Cambiado

- **La lista de tipos base es de Suite**: la constante `BASE_TYPES` de su
  `ThirdPartyTypesSeeder`. Un tipo base nuevo se agrega solo allí; el paquete no cambia ni
  sube de versión, salvo que uno de sus componentes filtre por el tipo nuevo.
- **Los tipos inactivos**: un tipo inactivo no se asigna a terceros nuevos, pero los que ya
  lo tienen siguen igual. Lo hacen cumplir el guardado de los tipos
  (`InactiveThirdPartyTypeException`, 422 con `error_code` `THIRD_PARTY_TYPE_INACTIVE` y el
  mensaje en `thirdPartyTypesId`) y el API por catálogo (al crear y al actualizar).
  - Las pantallas del paquete reciben también los tipos inactivos: el tercero que ya tiene
    uno conserva sus pestañas, y el selector de tipos solo ofrece los activos y los que el
    tercero ya tiene (marcados «inactivo»).
  - `ListThirdPartyTypesForModuleContract::execute()` recibe `bool $onlyActive = true`: para
    listar o editar terceros que ya existen se pide `onlyActive: false`.
  - El listado y el buscador por tipo siguen trayendo a los terceros de un tipo inactivo.
- El formulario Colaborador declara su tipo base (`'module' => 'employees'`,
  `'base_types' => ['EMPLEADO']`), igual que los formularios de las apps.
  `ResolveBaseThirdPartyTypeExtensionsContract` ya no valida que el código sea base: lo hace
  el seeder de Suite contra su lista.

### Agregado

- `Employees\Contracts\EmployeeEntityThirdPartyType`: el tipo de cada entidad del colaborador
  (`BANCO`, `EPS`, `ARL`, `AFP`, `CCF`, `CESANTIAS`), con `codes()`. En el frontend,
  `EMPLOYEE_ENTITY_TYPES` de `resources/extensions/employees/employeeExtension.js`.

### Retirado

- `Catalog\Contracts\BaseThirdPartyType` y `BASE_THIRD_PARTY_TYPES` (con
  `resources/utils/baseThirdPartyTypes.js`). `thirdPartySearchUrl` sigue exportado, ahora desde
  `resources/utils/thirdPartySearchUrl.js`.

### Qué hacer en cada app

1. Donde se usaba `BaseThirdPartyType::X->value` o `BASE_THIRD_PARTY_TYPES.X`, usar el código
   (por ejemplo `'CLIENTE'`) declarado en el módulo que filtra, o
   `EmployeeEntityThirdPartyType::codes()` para las entidades del colaborador.
2. Un listado de terceros de un módulo extensión que deba mostrar también a los de un tipo
   inactivo pide `ListThirdPartyTypesForModuleContract::execute($module, onlyActive: false)`.
3. Actualizar el paquete:
   ```bash
   composer update sodeker/third-parties-doma
   ```

## [0.5.0] - 2026-12-22

No obliga a ajustar las apps.

### Agregado

- Tipo base `PROPIETARIO` (`BaseThirdPartyType::Owner`, `BASE_THIRD_PARTY_TYPES.OWNER`),
  con el nombre inicial «Propietario». Ya son 15 tipos base.
- Módulos extensión que viven en una app, no en el paquete:
  - `app_forms` en la configuración: la app suma al catálogo el formulario de su extensión, y
    Suite la copia de cada uno (`database/third-party-forms/<app>/`).
  - El formulario puede declarar `module` y `base_types`: los tipos base que nacen ligados a ese
    módulo y a ese formulario.
  - `ResolveBaseThirdPartyTypeExtensionsContract`: el módulo y el formulario de cada tipo base,
    del paquete y de las apps. Lo usan el seeder de Suite y Tipos Tercero.
  - `ModuleThirdPartyController`: crear, editar, completar y ver el tercero de cualquier módulo
    extensión, con el módulo fijado en la ruta (`->defaults(...)`).

### Cambiado

- `ThirdPartyForm` solo abre la pestaña de una extensión que la app pinta (registrada con
  `registerThirdPartyExtension` o llenada por slots). Antes, una extensión de otra app abría una
  pestaña con «Sin datos adicionales.».

### Qué hacer en cada app

- Desplegar primero Suite y correr `php artisan tenant:migrate-all`: su migración vuelve a
  correr el seeder de tipos base y crea `PROPIETARIO` en todas las empresas.
- Suite pasa a ligar los tipos base con `ResolveBaseThirdPartyTypeExtensionsContract` en su
  seeder y en Tipos Tercero, en lugar de `BaseThirdPartyType::extension()`.

## [0.4.1] - 2026-12-21

No obliga a ajustar las apps.

### Cambiado

- Mensaje de tercero en uso (`ThirdPartyInUseException`, también en el API): «Tercero en uso,
  no se puede eliminar.»

## [0.4.0] - 2026-12-21

Tipos tercero base con código fijo en todas las empresas, listados y autocompletar filtrados por
uno o varios códigos, y la importación con tipo opcional. Obliga a ajustar las apps. **Acción en
la app:**

- **Suite primero:** desplegar Suite y correr `tenant:migrate-all` antes de usar esta versión en
  las demás apps. Sus migraciones agregan `is_base`, retiran «Sin Asignar» (`00`), unen `VENDEDOR`
  con `COMERCIAL`, crean los 14 tipos base en cada empresa y les dan su tipo a los bancos y
  entidades que ya usan los colaboradores.
- **Todas las apps:** `"sodeker/third-parties-doma": "^0.4"` y
  `composer update sodeker/third-parties-doma`.
- **Listados por tipo:** dejar de buscar el id del tipo por su código y usar
  `third_party_type_code` con los casos de `BaseThirdPartyType`. Una lista de tipos vacía ya no
  trae todos los terceros: trae ninguno.
- **Autocompletar o select2 de terceros:** pedir los tipos de cada campo con `types[]`
  (`thirdPartySearchUrl` y `BASE_THIRD_PARTY_TYPES`) y, si la ruta es de un solo módulo, fijar
  los que permite con `->defaults('third_party_types', [...])`.
- **Iris:** la ruta `employees.thirdParties.search` fija los tipos del banco, las entidades y el
  colaborador.
- Si la app construía `SaveEmployeeExtensionHandler` a mano o llamaba
  `ValidateThirdPartiesFromCatalogService::validateMany` con su firma anterior, ajustarlo (ver
  «Cambiado»).
- Si la app respondía `InvalidEmployeeExtensionException` en su manejador de excepciones, quitar
  ese bloque: ahora lo responde el paquete.
- Si la app publicó `config/doma-third-parties.php` con su propia sección `usage`, agregarle
  `extension_tables` y `employees` (ver la configuración del paquete). Sin ellas, un colaborador
  sigue impidiendo eliminar su tercero.
- Si la app tiene la configuración en caché (`config:cache`), regenerarla al desplegar.

### Agregado

- `BaseThirdPartyType` (`Catalog\Contracts`): los 14 tipos base con su código fijo, su nombre
  inicial y, en `EMPLEADO`, el módulo y el formulario que le liga el seeder. En el frontend,
  `BASE_THIRD_PARTY_TYPES` con los mismos códigos.
- `ListThirdPartiesContract` filtra por código con `third_party_type_code` (uno o varios). Con
  códigos e ids, basta con cumplir uno de los dos.
- `SearchThirdPartyOptionsContract::search($term, $typeCodes)` y `types[]` en
  `ThirdPartySearchController@search`. La ruta puede fijar los tipos que permite con
  `->defaults('third_party_types', [...])`; el navegador nunca los amplía.
- `thirdPartySearchUrl(url, typeCodes)` arma la URL del buscador con los tipos de un campo.
- `FilterThirdPartiesByTypeContract::idsWithTypes($ids, $typeCodes)`: de unos terceros, los que
  tienen alguno de esos tipos. Sirve para la guarda de servidor al guardar.
- `ThirdPartyTypeDTO::isBase`.
- `RenderInvalidEmployeeExtension`: la extensión Empleado inválida responde 422 con el mensaje de
  cada campo en todas las apps; la registra el provider del módulo.
- README de los contratos de `Catalog`, `Employees` y `TaxProfiles`.
- `ThirdPartyExtensionRemovalContract`: punto de extensión para eliminar el tercero. Cada
  extensión dice si sus datos se usan y se borra con él. Lo implementa
  `EmployeeExtensionRemovalService`.
- Configuración `usage.extension_tables` y `usage.employees` (`own_tables` y
  `extra_references`).

### Cambiado

- **El filtro por tipo falla cerrado:** una lista vacía, códigos que la empresa no tiene o tipos
  borrados devuelven ningún tercero, en el listado y en el buscador. Antes, una lista de ids
  vacía devolvía todos.
- Formulario Colaborador: el banco y cada entidad (EPS, ARL, AFP, CCF y Cesantías) buscan solo
  terceros de su tipo. Al guardar, `SaveEmployeeExtensionHandler` rechaza una entidad que no sea
  de su tipo («Debe ser un tercero de tipo EPS.»); recibe `FilterThirdPartiesByTypeContract` en
  su constructor.
- `InvalidEmployeeExtensionException`: nuevo `wrongEntityType()` y `fieldMessages()` con el
  mensaje de cada campo.
- Importación (`CreationSource::Importado`): el tipo es opcional. Sin tipo se exigen los
  obligatorios base; con tipo, también los de sus formularios en la empresa, igual que el API.
  Acepta `status` (`'1'` o `'0'`). El API (`/store`) sigue exigiendo al menos un tipo.
- `ValidateThirdPartiesFromCatalogContract::execute($thirdParties, $creationSource)` recibe el
  origen para aplicar esas reglas; por defecto, `CreationSource::Api`.
- **Eliminar un tercero:** su colaborador ya no impide eliminarlo si nadie lo usa (sin
  contratos, nóminas, vacaciones, novedades ni desprendibles); se borra lógicamente con él, con
  sus familiares y su escolaridad. Al eliminar también se borran lógicamente sus tipos, correos,
  adjuntos, perfil tributario y dirección, en una transacción y con la misma fecha; antes solo se
  borraban el tercero y su dirección. La bitácora tributaria se conserva.
- `DeleteThirdPartyHandler` borra la dirección y abre su transacción; recibe el repositorio de
  direcciones, las extensiones y la conexión en su constructor. El API ahora también borra la
  dirección.
- `ThirdPartyUsageRepositoryInterface::softDeleteOwnRecords()`.
- El buscador por tipo (`idsWithTypes`) ya no devuelve terceros eliminados.
- Mensaje de tercero en uso (`ThirdPartyInUseException`, también en el API): «No se puede
  eliminar porque ya tiene documentos, saldos u otra información asociada. Si ya no lo necesita,
  inactívelo.» En Suite se muestra como información, no como error.

## [0.3.0] - 2026-12-14

Adjuntos con una fila por documento (clasificación y detalle en la misma fila, sin modal) y la
zona de carga con el color de cada app. Se retira `AttachmentClassifyModal`. **Acción en la app:**

- **Todas las apps:** `"sodeker/third-parties-doma": "^0.3"` y
  `composer update sodeker/third-parties-doma`. No hay migraciones ni variables nuevas.
- **Páginas que suben adjuntos del tercero** (las que llaman `syncThirdPartyAttachments`): antes
  de confirmar el guardado, revisar los documentos por subir con `attachmentsIssue()` de
  `ThirdPartyForm` (o `pendingAttachmentsIssue(state, forms)`) y no guardar si devuelve un
  mensaje. Sin esa revisión, un documento cuya clasificación vence puede subirse sin fecha de
  vencimiento.
- Si la app importaba `AttachmentClassifyModal`, quitar ese uso.

### Agregado

- `pendingAttachmentsIssue(state, forms)` y `attachmentsIssue()` en `ThirdPartyForm`: antes de
  guardar, un documento por subir con un tipo que vence exige su fecha de vencimiento (y que no
  sea anterior a la expedición); si falta, se abre Adjuntos con el aviso. Las páginas que suben
  adjuntos lo llaman antes de confirmar.

### Cambiado

- Adjuntos con una fila por archivo, en columnas: el archivo (ícono o miniatura, nombre, peso y
  Por subir o Guardado), «Seleccione Clasificación» (selector agrupado por categoría), «Ingrese
  detalles o referencias» y las acciones. El nombre conserva siempre su espacio. Si la
  clasificación vence, la fila pide Fecha Expedición y Fecha Vencimiento debajo de la
  clasificación y del detalle. Los guardados muestran su clasificación y su detalle sin editar.
  En pantallas angostas, la clasificación y el detalle bajan debajo del nombre.
- Privado es un botón de candado con tooltip; ver y privado van en gris y quitar en rojo en todas
  las apps.
- La zona de carga lleva el color primario de cada app: borde punteado, ícono de nube y
  «Arrastre los archivos aquí o haga clic para seleccionarlos»; debajo, los formatos y el peso que
  se aceptan (prop `hint`, por defecto PDF, JPG, PNG, Word, Excel o PowerPoint hasta 10 MB). Se
  rellena con el tono suave del primario al pasar el mouse o al arrastrar.
- Los filtros (Todos, Sin clasificar, cada categoría, Vencidos y Por vencer) aparecen desde cinco
  documentos, sobre una lista sin grupos.

### Quitado

- `AttachmentClassifyModal` y su exportación: la clasificación va en la fila.
- El botón «Más datos» (⋮) de cada fila: el detalle va en la fila y privado es un botón.

## [0.2.0] - 2026-12-11

Los adjuntos del tercero se guardan con `sodeker/laravel-attachments`, por app y por empresa, y
se clasifican todos juntos. Obliga a ajustar las apps. **Acción en la app:**

- **Todas las apps:**
  - En `composer.json`, el repositorio de `sodeker/laravel-attachments` (si no lo tienen) y
    `"sodeker/third-parties-doma": "^0.2"`; luego
    `composer update sodeker/third-parties-doma --with-dependencies`:

    ```json
    "repositories": [
        { "type": "vcs", "url": "git@github.com:Sodeker-SAS/package-laravel-attachements.git", "no-api": true }
    ]
    ```

  - En el `.env` (y `.env.example`), `ATTACHMENTS_APP_PREFIX=<slug de la app>`: sin él, los
    archivos de todas las apps quedan bajo `app/`. La app que ya usa `sodeker/laravel-attachments`
    no cambia nada más; la que no, revisa `ATTACHMENTS_DISK` (por defecto `public`) y que exista
    el enlace `storage:link`.
  - `doma-third-parties.app` toma `SSO_APP_SLUG`; en Suite, `suite`. Si la app publicó
    `config/doma-third-parties.php`, quitar `disk` y agregar
    `'app' => env('DOMA_THIRD_PARTIES_APP', env('SSO_APP_SLUG', 'suite'))`.
- **Suite:** antes de usar esta versión, correr la migración tenant
  `shared/ThirdParties/2026_12_11_120000_add_storage_app_to_shd_third_party_attachments`
  (`tenant:migrate-all`).

### Agregado

- Contratos para los módulos con pantalla propia: `SaveThirdPartyAttachmentContract`,
  `ListThirdPartyAttachmentsContract` y `DeleteThirdPartyAttachmentContract`. Ver
  `src/ThirdParties/Contracts/README.md`.
- Clasificar documentos en una sola vista (`AttachmentClassifyModal`): una fila por archivo con
  Tipo Documento (un selector agrupado por categoría), Detalle, las fechas si el tipo vence y
  Privado. Se abre al cargar archivos, con «Clasificar (n)» para los pendientes y con
  «Clasificar» en cada uno.
- Navegación en Adjuntos: Todos (agrupado por categoría), Sin clasificar, cada categoría,
  Vencidos y Por vencer, con su número. Miniatura de las imágenes.
- La ficha usa la misma sección de adjuntos, en solo lectura (`readonly`).
- `Select2` acepta `group-field` para agrupar las opciones en `<optgroup>`.
- Exportados: `AttachmentsSection`, `AttachmentClassifyModal`, `isImageAttachment`,
  `documentCategoryOptions`, `documentTypeOptions`, `documentClassification`,
  `documentCategoryKey`, `groupDocumentsByCategory`, `documentFilters`, `filterDocuments`,
  `documentExpiryState` y `EXPIRING_SOON_DAYS`.

### Cambiado

- El archivo de cada adjunto queda en
  `{app}/{empresa}/third_parties/third_party/{tercero}/{documents|avatar|signature}/`, en el
  destino que la empresa tenga para `third_parties.<carpeta>` (o el disco por defecto). Antes
  quedaba en `documentos/terceros/{id}` del disco `public`, sin separar por empresa.
- Se valida el tipo real del contenido y el peso (`sodeker/laravel-attachments`). La foto y la
  firma solo aceptan JPG o PNG (ya no WEBP).
- La fila guarda la clave del archivo, dónde quedó y la app que lo escribió; la dirección se arma
  al leer. Un archivo que otra app guardó en su disco local se muestra desde esa app. Los
  adjuntos anteriores guardan su dirección y se ven igual.
- `SaveThirdPartyAttachmentCommand` recibe el archivo (`AttachmentBinary`) en lugar del nombre,
  la dirección y el peso; `ThirdPartyAttachmentDTO::fromDomain()` recibe la dirección.

### Corregido

- El contador del modal de clasificar empezaba en 2 y terminaba en «6 de 5»: ahora todos los
  archivos se clasifican en la misma vista.

### Quitado

- `ThirdPartyAttachmentFileStorage`, `StoredThirdPartyFile` y la opción `doma-third-parties.disk`
  (`DOMA_THIRD_PARTIES_DISK`).

## [0.1.0] - 2026-12-11

Crear sobre un tercero que ya existe, sin salir de Crear, y responsabilidades solo con el código
`O-xx` de la DIAN. Obliga a ajustar las apps que usan la tarjeta de 0.0.2. **Acción en la app:**

- **Suite:** rutas `GET third-parties/identification-suggestions` y
  `GET third-parties/{uuid}/existing` con `casbin:thirdParties,create`. Quitar un adjunto pasa a
  `casbin:thirdParties,edit`. La página Crear usa `identification-suggestions-url`,
  `selected-third-party`, `matched-third-party`, `@select-existing` y `@clear-existing`. Antes de
  usar esta versión, correr las migraciones tenant que homologan `0-xx` a `O-xx` y completan las
  maestras del perfil tributario (`tenant:migrate-all`).
- **Iris:** rutas `employees.identificationSuggestions` y `employees.existingThirdParty` con
  `suite.permission:employees,create`. Quitar un adjunto pasa a `suite.permission:employees,edit`.
  La página del colaborador usa las mismas props que Suite.
- **Demás apps:** nada.

### Agregado

- Sugerencias en el número de identificación al crear (`IdentificationNumberInput`): con
  `identification-suggestions-url`, al digitar 3 caracteres lista los terceros que ya existen,
  con sus tipos. Elegir uno emite `select-existing`; la página carga sus datos en el mismo
  formulario. En Colaboradores, los que ya son colaboradores se ven y no se eligen.
- Alerta light «Tercero existente. Es {nombre}» con `matched-third-party` (el tercero que devuelve
  validar la identificación): el texto en gris, el nombre en negrita con el primary, y el botón
  «Usar Tercero», que emite `select-existing`. En Colaboradores, si ya es colaborador, lo dice y
  no muestra el botón.
- Alerta «Tercero existente en DOMA.» cuando se cargó un tercero o lo que tiene es informativo.
  Con el permiso de editar: «Edita sus datos si necesitas actualizarlos.» y el botón «Editar»; sin
  él: «Solo puedes completar los datos que faltan.». «Quitar» emite `clear-existing`.
- `fullName` en las sugerencias y en el resumen de validar la identificación.
- Marca por pestaña y por sección, con el ícono relleno «!» (`ri-error-warning-fill`) del mismo
  tamaño que el de las alertas: amarilla con campos pendientes que aún no se han validado
  (obligatorios vacíos, DV que no cuadra), calculados en vivo; roja con los campos que la validación
  rechazó (`errors`). Las secciones y pestañas aceptan `pending` además de `errors`.
- `naturalPersonInitials()` y `thirdPartyAvatarInitials()` en `thirdPartyDisplay.js`, y la prop
  `initials` de `ThirdPartyFormHeader`.
- `ThirdPartyWebController::identificationSuggestions()` y `existing()`, y en Colaboradores
  `EmployeeThirdPartyController::identificationSuggestions()` y `existing()`.
- Guardar desde Crear con el `id` del tercero elegido actualiza ese tercero:
  - Con el permiso de editar se acepta todo; el formulario lo habilita con «Editar».
  - Sin él, solo se completa lo que falta: se conservan los grupos con dato, los tipos se suman
    sin quitar ninguno, y las extensiones y los adjuntos guardados no se tocan.
  - En Colaboradores, un tercero que ya es colaborador responde 409 `EMPLOYEE_ALREADY_EXISTS`.
- `locked-fields` admite `types`, `attachments` y `extensions.<código>`. Los tipos que el tercero
  ya tenía no se quitan, la foto, la firma y los documentos guardados no se cambian ni se quitan,
  y las pestañas de extensión con datos se ven informativas. Lo nuevo siempre se puede agregar.
- `ThirdPartyTypesLinksRepositoryInterface::typeDescriptionsByThirdParty()` y
  `EmployeeExtensionRepositoryInterface::thirdPartyIdsWithEmployee()`, consultas por lotes para las
  sugerencias.

### Cambiado

- El aviso de lo informativo pasa a la alerta «Tercero existente en DOMA.»: ya no dice «Tercero
  compartido». Las alertas usan solo clases del tema, así que se ven igual en todas las apps y
  cambian solo los colores.
- Completar un colaborador sin el permiso de editar no deja quitar los adjuntos guardados.
- El contador numérico de pendientes en rojo pasa al ícono «!» amarillo o rojo: en la pestaña,
  junto al nombre; en la sección, en la esquina superior derecha del ítem. La marca de la sección
  («Lectura») y la cantidad de registros siguen en la línea. Las secciones quedan un poco más
  separadas para que la marca no toque la de arriba.
- Las iniciales del avatar de una persona natural son las de su primer nombre y su primer apellido,
  en el formulario y en la ficha. La razón social y el nombre libre siguen con sus dos primeras
  palabras.
- Los títulos de grupo del submenú van alineados con el borde de las secciones, y desde el segundo
  llevan una línea a la derecha que lo separa del anterior.
- Las responsabilidades solo se aceptan con el código de la DIAN, `O-xx` (Suite homologa el
  catálogo de `0-xx` a `O-xx`): `/store`, `/update`, sus validaciones y los contratos en local
  rechazan un `0-xx`. Solo el endpoint heredado `/create` sigue recibiéndolo, lo guarda como
  `O-xx` y lo avisa.
- Las maestras del perfil tributario las crea Suite (`shd_ciiu_activities`, la categoría y la
  vigencia de `shd_tax_regime_types` y `shd_tax_regime_type_incompatibilities`). La CIIU se lee
  por revisión: si hay más de una, gana la más reciente.
- La actividad CIIU se elige con `RemoteAutocompleteField`, el autocompletar de DOMA: busca desde
  dos caracteres, sin lupa, con «Seleccione Actividad CIIU». La búsqueda CIIU recibe `?q=` (y
  todavía `?search=`).
- Los registros «Sin Asignar» de las maestras (código `0` o `00`) y los terceros reservados no se
  listan en ningún lugar: selectores, filtros, buscadores ni el listado de terceros, incluido el
  del API (`UnassignedCatalogCode`). Las búsquedas exactas por código sí los resuelven.

### Retirado

- La tarjeta del tercero existente en `ThirdPartyForm` (`existing-third-party`,
  `existing-actions` y el evento `existing-action`). `findThirdPartyByIdentification` se mantiene.
- `fields/AutocompleteField.vue`: la actividad CIIU usa `RemoteAutocompleteField`, el selector
  estándar de DOMA, y ningún otro campo lo usaba.

## [0.0.2] - 2026-12-09

Las pantallas de Terceros pasan de Suite al paquete, y los módulos extensión protegen los datos
del tercero compartido. **Acción en la app:**

- **Suite:** apuntar las rutas de Terceros y de Empresa a `ThirdPartyWebController` y registrar
  un adaptador de `ModulePermissionGatewayInterface` con sus permisos (Casbin).
- **Iris:** registrar un adaptador de `ModulePermissionGatewayInterface` con
  `SuiteAuthorizationContract`. Sin él, el paquete niega todo y editar un colaborador responde 403.
- **Demás apps:** nada.

### Agregado

- `ThirdPartyWebController`: listado, crear, ver, editar, guardar, borrar, validar identificación,
  buscador, unificar y refrescar, con sus requests (`SaveThirdPartyWebRequest`,
  `FilterThirdPartiesWebRequest`). Las vistas y el módulo de permisos se configuran en
  `doma-third-parties.third_parties`.
- Buscador de terceros (`AutocompleteThirdPartiesService`) con filtro por código de tipo.
- Punto de extensión `ThirdPartyExtensionViewContract` para mostrar la pestaña de cada extensión
  en Terceros sin que Terceros dependa de ella. Empleado lo implementa.
- Validar identificación devuelve el tercero que ya la tiene (nombre, tipos y uuid).
  `ThirdPartyForm` lo muestra en una tarjeta con las acciones que pase la página
  (`existing-third-party`, `existing-actions`, evento `existing-action`), y
  `findThirdPartyByIdentification` lo consulta.
- Tercero compartido en módulos extensión, que es el tercero sin tipos o con algún tipo de
  otro módulo:
  - Lo que ya tiene se ve informativo (`locked-fields`).
  - Con el permiso de editar del módulo aparece «Editar», que lo habilita (`can-unlock-fields`).
  - Sin ese permiso solo se completa lo que falta, y el servidor conserva lo guardado.
  - El servidor guarda sobre el estado de la base: nada se descarta por no verse en pantalla.
  - Las reglas viven en `ThirdPartySharedFieldsPolicy`.
- Puerto `ModulePermissionGatewayInterface` para preguntar permisos a la app. Por defecto niega
  todo (`DenyAllModulePermissionGateway`).

### Cambiado

- `SearchRepositoryInterface::search()` recibe `filters` antes que `selectFields`, como su
  implementación.
- Borrar un tercero desde la pantalla también retira su dirección.

## [0.0.1] - 2026-12-09

Primera versión: terceros de DOMA-183 (formulario, ficha, perfil tributario, tipos con
formularios y terceros por lotes), frontend y backend. **Acción en la app:** instalarlo
(`composer require sodeker/third-parties-doma:^0.0`, ver "Publicar una versión" en el README),
cambiar el import de `ThirdPartyForm`, pasar
las secciones propias de la página (adjuntos, correos) a `extra-sections` y al slot `contact`,
pasar los formularios de extensión en `extension-tabs`, usar `ThirdPartyDetail` en la ficha y
agregar `flatpickr` y `vue-flatpickr-component` si la app no los tiene.

### Agregado

- Estructura del paquete: `composer.json`, plugin de Vite (`vite.js`) con el alias
  `@doma-third-parties` y el modo local para probar sin publicar, igual que
  `package-doma-frontend` y `package-vue-tables`.
- `ThirdPartyForm`: el formulario que usan Terceros (crear y editar) y Empresa en Suite, con la
  misma API (props, `v-model`, `clear-error`, slot `contact` y variante `sheet`).
- `ThirdPartyForm` en pestañas (variante `tabs`, por defecto): arriba, Información Básica y una
  pestaña por formulario de extensión de cada tipo de tercero (`extension-tabs`), que aparece al
  elegir el tipo; a la izquierda, el submenú de secciones de la pestaña abierta (Identificación,
  Dirección, Contacto y las de `extra-sections`). Contador rojo de pendientes por sección y por
  pestaña y apertura de la primera con pendientes al validar. La variante `default` (secciones
  con título) se reemplaza por `tabs`; `sheet` de Empresa no cambia.
- Tipos tercero en el encabezado del formulario (`ThirdPartyTypesPicker`, con
  `editable-types`): una etiqueta por tipo con su X para quitarlo y «+ Tipo», que lista los
  tipos de la empresa con las pestañas que abre cada uno. Marcar un tipo abre sus pestañas;
  quitarlo cierra las que ningún otro tipo pide y descarta lo diligenciado en ellas, con
  confirmación. Sin tipos es un
  tercero base, de uso genérico: el formulario no se bloquea y la ficha lo marca como
  «Tercero Base».
- Encabezado del formulario (`ThirdPartyFormHeader`), con la misma cara que el de la ficha: foto,
  nombre e identificación que se van diligenciando, tipos marcados y firma. La foto y la firma se
  suben, cambian o quitan ahí, sin sección propia.
- Perfil tributario completo en su propia pestaña, que aparece solo si algún tipo elegido tiene
  asociado el formulario `taxProfile` (`forms` del tipo; provisional: si el tipo exige alguno de
  sus campos), en tres secciones (Datos Tributarios, Responsabilidades e ICA Municipal), con los datos de la matriz de reglas contables (TER-01 a
  TER-15) y de la propuesta de perfil tributario. `DateField` (flatpickr) para las fechas.
- `ThirdPartyDetail`: la ficha del tercero, con encabezado (avatar, identificación, tipos de
  tercero y estado) y las pestañas Datos Generales y Perfil Tributario, más las de la página.
- Backend: librería Laravel autodescubierta (`Sodeker\ThirdParties\DomaThirdPartiesServiceProvider`)
  con los módulos `Catalog`, `ThirdParties` y `Employees`, `config/doma-third-parties.php`
  (conexiones, disco y rutas por app) y pruebas con Pest y testbench. Ninguna ruta se carga si
  la app no la habilita.
- Copias internas de lo que usa el formulario, tomadas de Suite: `Select2`, `InputDialingCodes`,
  `AddressModal`, `useSweetAlert`, `useFetchPetition` y las reglas de identificación, régimen
  tributario y requisitos por tipo de tercero.
- Catálogo de formularios en el paquete (`resources/forms/*.php`): Información Básica, Perfil
  Tributario y Colaborador, con sus campos y categorías de adjuntos. Un formulario o un campo
  puede depender de una app (`requires_app`: Colaborador de Iris, Centro Costos de SAT) o de datos
  de la empresa (`requires_data`, que confirma quien implemente `ThirdPartyFieldDataContract`:
  Centro Costos solo con centros activos). Sin la app o sin los datos, no se pinta ni se exige.
- Tipos tercero por empresa: sus formularios, los campos que exige cada uno y los módulos que
  los usan (`shd_third_party_type_modules`). Contratos `ResolveThirdPartyFormsContract`,
  `ListThirdPartyTypesWithFormsContract`, `ListThirdPartyTypesForModuleContract` (reemplaza el
  tipo EMPLEADO fijo de Iris) y `ListContractedAppsContract`.
- Guarda al eliminar un tercero: solo se revisa el que se intenta eliminar. Si otro registro de la
  empresa lo usa (llaves foráneas hacia `shd_third_parties.id` y las referencias sin llave de
  `usage.extra_references`), no se elimina y responde 409 con `THIRD_PARTY_IN_USE`; si no, se
  borra lógicamente. Reemplaza la lista de terceros no eliminables que se armaba en el listado.
- Perfil tributario en sus propias tablas (módulo `TaxProfiles`): versiones con vigencia
  (`valid_from`/`valid_to`), responsabilidades con vigencia, persona sin determinar cuando no se
  conoce y códigos de la DIAN `O-xx` (se aceptan `0-xx`). Contrato
  `SaveThirdPartyTaxProfileContract`.
- Terceros por lotes con códigos de catálogo: validar, crear (todo o nada) y actualizar (solo lo
  que cambia, con historial). Lo tributario se guarda en el perfil. Rutas del API
  (`/api/v1/third-parties/store`, `store/validate`, `update`, `update/validate`) y contratos para
  usarlo en local sin API: `ValidateThirdPartiesFromCatalogContract`,
  `CreateThirdPartiesFromCatalogContract`, `ValidateThirdPartiesUpdateFromCatalogContract` y
  `UpdateThirdPartiesFromCatalogContract`.
- `POST /api/v1/third-parties/create` (FileMaker) obsoleto: recibe el mismo cuerpo, lo adapta al
  flujo de `/store` y responde igual que antes, con `deprecation` (reemplazo, datos que cambian y
  avisos del tercero) y las cabeceras `Deprecation` y `Link`.
