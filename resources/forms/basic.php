<?php

declare(strict_types=1);

/*
 * Formulario «Información Básica» del catálogo de terceros.
 *
 * Información básica del tercero: identificación, ubicación y contacto. Aplica a todo tercero.
 * El código del formulario y el de cada campo se guardan en la base (tipos tercero),
 * así que no cambian: un campo se retira, no se renombra.
 */
return [
    'code' => 'basic',
    'name' => 'Información Básica',
    'kind' => 'core',
    'sort_order' => 10,
    'fields' => [
        ['code' => 'identificationTypeId', 'name' => 'Tipo Identificación', 'section' => 'identification'],
        ['code' => 'countryId', 'name' => 'País', 'section' => 'location'],
        ['code' => 'address', 'name' => 'Dirección', 'section' => 'location'],
        ['code' => 'phoneNumber', 'name' => 'Teléfono', 'section' => 'contact'],
        ['code' => 'emails', 'name' => 'Correos', 'section' => 'contact'],
    ],
    'document_categories' => [
        [
            'code' => 'soportes',
            'name' => 'Soportes',
            'types' => [
                ['code' => 'documentoSoporte', 'name' => 'Documento Soporte', 'has_expiration' => false],
                ['code' => 'documentoIdentidad', 'name' => 'Documento Identidad', 'has_expiration' => false],
                ['code' => 'certificadoBancario', 'name' => 'Certificación Bancaria', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
    ],
];
