<?php

declare(strict_types=1);

/*
 * Configuración de sodeker/third-parties-doma por aplicación.
 *
 * Cada app publica este archivo (`php artisan vendor:publish --tag=doma-third-parties-config`)
 * y ajusta qué rutas carga y con qué middleware. Los valores por defecto no cargan
 * ninguna ruta: una app hija que solo usa los handlers en local no necesita cambiar nada.
 */
return [

    /*
     * Conexiones. Los terceros, sus tipos y sus extensiones viven en la base de la
     * empresa (`tenant`). Del landlord el paquete solo lee qué empresa es y qué apps
     * tiene contratadas.
     */
    'connections' => [
        'tenant' => env('DOMA_THIRD_PARTIES_TENANT_CONNECTION', 'tenant'),
        'landlord' => env('DOMA_THIRD_PARTIES_LANDLORD_CONNECTION', 'landlord'),
    ],

    /*
     * Catálogo de formularios de terceros: un archivo PHP por formulario. En la base
     * solo se guardan los códigos (del formulario y de sus campos), así que un código
     * nunca cambia. Un formulario nuevo es un archivo más en esta lista.
     */
    'forms' => [
        __DIR__.'/../resources/forms/basic.php',
        __DIR__.'/../resources/forms/taxProfile.php',
        __DIR__.'/../resources/forms/employees.php',
    ],

    /*
     * Formularios de extensión que no son del paquete: los de un módulo extensión que vive
     * en una app (sus campos, el módulo que los guarda y los tipos base que nacen ligados a
     * él). La app agrega aquí su archivo; Suite agrega la copia de cada uno, que versiona en
     * `database/third-party-forms/<app>/`, para que Sódeker los configure en Tipos Tercero.
     * Mismo formato que los del paquete.
     */
    'app_forms' => [],

    /*
     * Terceros sin tipo. Solo el módulo Terceros de Suite crea o deja terceros sin
     * tipo (uso genérico); en cualquier otro módulo el tercero lleva al menos uno de
     * los tipos del módulo.
     */
    'allow_without_type' => (bool) env('DOMA_THIRD_PARTIES_ALLOW_WITHOUT_TYPE', false),

    /*
     * Eliminar un tercero. Antes del borrado lógico se revisa si otro registro de la
     * empresa lo usa: las llaves foráneas hacia `shd_third_parties.id` se descubren
     * solas; aquí van las referencias que no tienen llave foránea (se revisan si la
     * tabla existe en la base de la empresa). Si está en uso, no se elimina: se puede
     * inactivar.
     *
     * - `ignored_table_prefixes`: tablas del propio tercero (tipos, correos, adjuntos,
     *   perfil tributario…). No cuentan como uso y se borran lógicamente con él.
     * - `extension_tables`: tablas de las extensiones del tercero. Tampoco cuentan: la
     *   extensión revisa si sus datos se usan y se borra con el tercero.
     * - `employees`: la extensión Empleado. Lo que apunta a `irs_employees.id` cuenta
     *   como uso del colaborador (contratos, nómina, vacaciones…), salvo `own_tables`,
     *   sus datos propios, que se borran con él. `extra_references` son las columnas
     *   que apuntan al colaborador sin llave foránea.
     */
    'usage' => [
        'ignored_table_prefixes' => ['shd_third_party_'],
        'extension_tables' => ['irs_employees'],
        'extra_references' => [
            'irs_payslip_deliveries' => ['third_party_id'],
            'sat_voucher_balance_impacts' => ['third_party_id'],
        ],
        'employees' => [
            'own_tables' => [
                'irs_employees_family_members',
                'irs_employee_educations',
                'irs_employee_attachments',
                'irs_employees_atachments',
            ],
            'extra_references' => [
                'irs_novelties' => ['employee_id'],
                'irs_payslip_deliveries' => ['employee_id'],
                'irs_electronic_payroll_logs' => ['employee_id'],
                'irs_payroll_run_employee_events' => ['employee_id'],
                'irs_employee_overtime_limit_excesses' => ['employee_id'],
            ],
        ],
    ],

    /*
     * App que usa el paquete (su slug en `apps`). Los adjuntos guardan qué app los
     * escribió: un disco local solo lo tiene esa app, y las demás los muestran desde
     * su dirección. Las apps hijas ya declaran `SSO_APP_SLUG`; Suite queda en `suite`.
     *
     * El archivo de cada adjunto lo guarda `sodeker/laravel-attachments`, con su
     * configuración (`ATTACHMENTS_APP_PREFIX`, `ATTACHMENTS_DISK`, los formatos
     * permitidos y el destino de cada empresa en `tenant_disks`, propósito
     * `third_parties.documents`, `third_parties.avatar` o `third_parties.signature`).
     */
    'app' => env('DOMA_THIRD_PARTIES_APP', env('SSO_APP_SLUG', 'suite')),

    /*
     * Peso máximo de cada adjunto, en KB.
     */
    'max_upload_kb' => (int) env('DOMA_THIRD_PARTIES_MAX_UPLOAD_KB', 10240),

    /*
     * Terceros por lotes (crear, validar y actualizar por códigos de catálogo).
     * Los máximos son por petición del API (`/store`, `/store/validate`, `/update` y
     * `/update/validate`); las apps que usan los contratos en local no tienen tope.
     * `chunk` es el tamaño de bloque, y de transacción, al crear en modo parcial
     * (importaciones grandes). Las variables de entorno son las mismas de antes.
     */
    'batch' => [
        'validate_max' => (int) env('THIRD_PARTIES_API_VALIDATE_MAX', 200),
        'store_max' => (int) env('THIRD_PARTIES_API_STORE_MAX', 100),
        'update_validate_max' => (int) env('THIRD_PARTIES_API_UPDATE_VALIDATE_MAX', 200),
        'update_max' => (int) env('THIRD_PARTIES_API_UPDATE_MAX', 100),
        'chunk' => (int) env('THIRD_PARTIES_BATCH_CHUNK', 100),
    ],

    /*
     * Rutas que carga la app. `middleware` es la pila del grupo; el permiso de cada
     * acción se arma con `permission_middleware` (`casbin` en Suite,
     * `suite.permission` en las apps hijas) y el código del módulo.
     */
    'routes' => [
        'web' => [
            'enabled' => false,
            'middleware' => ['web'],
        ],
        'api' => [
            'enabled' => false,
            'prefix' => 'api/v1',
            'middleware' => ['api', 'auth.api', 'tenant.api'],
        ],
        'permission_middleware' => 'suite.permission',
    ],

    /*
     * Pantallas de Terceros (Suite): vistas Inertia y código del módulo en los
     * permisos (acciones view, create, edit, delete y advancedTaxProfile).
     */
    'third_parties' => [
        'permission_module' => env('DOMA_THIRD_PARTIES_PERMISSION_MODULE', 'thirdParties'),
        'views' => [
            'index' => 'ThirdParties/Index',
            'create' => 'ThirdParties/Create',
            'edit' => 'ThirdParties/Edit',
            'show' => 'ThirdParties/Show',
        ],
    ],

    /*
     * Módulo Empleados de una app (Iris): vistas Inertia y código del módulo en
     * los permisos. Con el permiso de editar se habilita lo que un tercero
     * compartido ya tiene; sin él, solo se completa lo que falta.
     */
    'employees' => [
        'permission_module' => env('DOMA_THIRD_PARTIES_EMPLOYEES_PERMISSION_MODULE', 'employees'),
        'views' => [
            'create' => 'Employees/Create',
            'edit' => 'Employees/Edit',
            'show' => 'Employees/Show',
        ],
    ],

];
