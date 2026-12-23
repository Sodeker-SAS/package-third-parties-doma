<?php

declare(strict_types=1);

// Formulario de extensión de una app, solo para pruebas.
return [
    'code' => 'partners',
    'name' => 'Aliado',
    'kind' => 'extension',
    'sort_order' => 50,
    'module' => 'partnersModule',
    'base_types' => ['inmob', 'PROPIETARIO'],
    'fields' => [
        ['code' => 'partnerLinkage', 'name' => 'Vinculación', 'section' => 'linkage'],
    ],
];
