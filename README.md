# sodeker/third-parties-doma

Terceros de DOMA en un solo lugar, frontend y backend. Suite y las apps hijas usan el mismo código
para leer y escribir terceros en la base de la empresa, sin pasar por la API de Suite ni por
DataBridge:

- el tercero base: identificación, dirección, contacto, correos y adjuntos;
- el perfil tributario con vigencias, responsabilidades, actividades CIIU y perfiles municipales;
- los formularios que exige cada tipo tercero de la empresa;
- las extensiones por app (la primera, Colaborador de Iris).

## Documentación

Toda la documentación vive en el portal (`sodeker-documentations`), sección **Terceros**:

| Página | Qué explica |
|---|---|
| `/docs/terceros/vision-general` | Qué es, quién lo usa y cómo se reparte entre el paquete y las apps |
| `/docs/terceros/modelo-de-datos` y `/docs/terceros/reglas-del-tercero` | Tablas y reglas de un tercero |
| `/docs/terceros/reglas-de-arquitectura` | Cómo se aplican las reglas del ecosistema (DEP-35, DEP-36) y lo pendiente |
| `/docs/terceros/instalacion-y-configuracion` | Instalar en una app y configurar |
| `/docs/terceros/tipos-y-formularios`, `contratos`, `perfil-tributario`, `adjuntos`, `extensiones` | Backend |
| `/docs/terceros/formulario-y-ficha`, `utilidades-frontend` | Frontend |
| `/docs/terceros/api` y siguientes | API `/api/v1/third-parties` y consumo por lotes |
| `/docs/terceros/manual-*` | Manual de usuario de las pantallas |

Las firmas de los contratos de `src/ThirdParties` están además en
[`src/ThirdParties/Contracts/README.md`](src/ThirdParties/Contracts/README.md). Los cambios de
cada versión, en [`CHANGELOG.md`](CHANGELOG.md).

## Estructura

```
resources/
├── index.js        punto de entrada público: import { … } from '@doma-third-parties'
├── components/     ThirdPartyForm y ThirdPartyDetail (públicos), y sus pestañas, secciones y campos
├── extensions/     extensiones del formulario por formulario (employees)
├── forms/          catálogo de formularios: basic, taxProfile y employees, un archivo por formulario
├── composables/    piezas internas del formulario
└── utils/          funciones sin Vue: identificación, perfil tributario, requisitos por tipo, adjuntos y extensiones
src/                backend (Sodeker\ThirdParties\)
├── DomaThirdPartiesServiceProvider.php   provider raíz (autodescubierto)
├── Catalog/        formularios, lo que exige cada tipo y los tipos de cada módulo
├── ThirdParties/   el tercero base, sus correos, adjuntos, API y pantallas
├── TaxProfiles/    el perfil tributario
├── Employees/      la extensión Colaborador (Iris)
└── Support/        piezas técnicas comunes
config/doma-third-parties.php   conexiones, disco, formularios, rutas por app y límites de los lotes
tests/              Pest + testbench
vite.js             plugin de Vite que conecta el paquete con la app
```

Solo lo que exporta `resources/index.js` es público en el frontend, y en el backend, los
contratos de cada `src/<Modulo>/Contracts`. El paquete no publica migraciones: el esquema lo
administra Suite.

## Instalar en una aplicación

```json
"repositories": [
    { "type": "vcs", "url": "git@github.com:Sodeker-SAS/package-third-parties-doma.git", "no-api": true },
    { "type": "vcs", "url": "git@github.com:Sodeker-SAS/package-laravel-attachements.git", "no-api": true }
]
```

```bash
docker compose exec php composer require sodeker/third-parties-doma:^0.4
```

El resto (Vite, variables de entorno como `ATTACHMENTS_APP_PREFIX`, rutas y permisos) está en
`/docs/terceros/instalacion-y-configuracion`.

## Desarrollar el paquete en local

### Conectar una aplicación a la copia local (una sola vez)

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

1. Registrar los cambios en `CHANGELOG.md`. Mientras el paquete esté en `0.x`, un cambio que
   obliga a ajustar las apps sube el número del medio, y el CHANGELOG dice qué hacer en cada una.
2. Crear el tag `vX.Y.Z` sobre la rama publicada y subirlo.
3. En cada app, actualizar la restricción de `composer.json` si cambió el número del medio y correr
   `composer update sodeker/third-parties-doma`. Revisar que el lock solo cambie el paquete.

## Convenciones

- Vue 3 en JavaScript, como en las apps.
- Estilos de cada componente en `<style scoped>`. **Ningún color fijo**: todo sale de las
  variables del tema del proyecto (`--vz-*` de Velzon), y el radio es
  `var(--vz-border-radius, 0.25rem)`.
- Rótulos directos, sin conectores.
- Ningún import con `@/`: ese alias apunta a `resources/js` de la app que compila y el paquete
  no puede depender de cómo está organizada cada una. Dentro del paquete, rutas relativas.
- Cada componente o utilidad pública se exporta en `resources/index.js`.
- **PHP:** las reglas de arquitectura de las apps (`REGLAS_ARQUITECTURA.md`):
  `declare(strict_types=1)`, clases `final`, capas Domain / Application / Infrastructure por
  módulo, un provider por módulo registrado desde el provider raíz, y nada de `env()` fuera de
  `config/`. Los modelos usan las conexiones de `config('doma-third-parties.connections')`.
- Código, comentarios y documentación en español.
