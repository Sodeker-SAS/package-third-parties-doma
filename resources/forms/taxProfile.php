<?php

declare(strict_types=1);

/*
 * Formulario «Perfil Tributario» del catálogo de terceros.
 *
 * Perfil tributario del tercero (Información RUT y Configuración Avanzada).
 * El código del formulario y el de cada campo se guardan en la base (tipos tercero),
 * así que no cambian: un campo se retira, no se renombra.
 */
return [
    'code' => 'taxProfile',
    'name' => 'Perfil Tributario',
    'kind' => 'shared',
    'sort_order' => 20,
    'fields' => [
        ['code' => 'taxpayerTypeId', 'name' => 'Tipo Persona', 'section' => 'rut'],
        ['code' => 'vatResponsibility', 'name' => 'Responsabilidad IVA', 'section' => 'rut'],
        ['code' => 'legislationTypeId', 'name' => 'Tipo Legislación', 'section' => 'rut'],
        ['code' => 'rutFormNumber', 'name' => 'Número Formulario RUT', 'section' => 'rut'],
        ['code' => 'taxRegimeTypeId', 'name' => 'Responsabilidades RUT', 'section' => 'responsibilities'],
        ['code' => 'mainEconomicActivity', 'name' => 'Actividad Principal', 'section' => 'activities'],
    ],
    'document_categories' => [
        [
            'code' => 'tributarios',
            'name' => 'Tributarios',
            'types' => [
                ['code' => 'rut', 'name' => 'RUT', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
    ],
];
