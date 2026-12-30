<?php

declare(strict_types=1);

/*
 * Formulario «Colaborador» del catálogo de terceros.
 *
 * Datos del colaborador para nómina: personales, entidades de seguridad social, banco y familiares.
 * El código del formulario y el de cada campo se guardan en la base (tipos tercero),
 * así que no cambian: un campo se retira, no se renombra.
 */
return [
    'code' => 'employees',
    'name' => 'Colaborador',
    'kind' => 'extension',
    'sort_order' => 30,
    // Mientras guarde en tablas de Iris (`irs_employees`…), solo aplica en empresas con Iris.
    'requires_app' => 'iris',
    // Módulo que guarda la extensión y tipo base que nace ligado a él (EMPLEADO). El
    // seeder de tipos de Suite liga el tipo al módulo y al formulario en todas las empresas.
    'module' => 'employees',
    'base_types' => ['EMPLEADO'],
    'fields' => [
        ['code' => 'birthDate', 'name' => 'Fecha Nacimiento', 'section' => 'personal'],
        ['code' => 'genderId', 'name' => 'Género', 'section' => 'personal'],
        ['code' => 'bloodTypeId', 'name' => 'Tipo Sangre', 'section' => 'personal'],
        // Solo con SAT contratado y centros de costos activos: si no, el campo no se pinta ni se exige.
        ['code' => 'costCenterCode', 'name' => 'Centro Costos', 'section' => 'personal', 'requires_app' => 'sat', 'requires_data' => 'activeCostCenters'],
        ['code' => 'payrollEmail', 'name' => 'Correo Nómina', 'section' => 'personal'],
        ['code' => 'bankId', 'name' => 'Banco', 'section' => 'entities'],
        ['code' => 'accountTypeId', 'name' => 'Tipo Cuenta', 'section' => 'entities'],
        ['code' => 'accountNumber', 'name' => 'Número Cuenta', 'section' => 'entities'],
        ['code' => 'epsId', 'name' => 'EPS', 'section' => 'entities'],
        ['code' => 'arlId', 'name' => 'ARL', 'section' => 'entities'],
        ['code' => 'affiliationDateArl', 'name' => 'Fecha Afiliación ARL', 'section' => 'entities'],
        ['code' => 'levelArl', 'name' => 'Nivel ARL', 'section' => 'entities'],
        ['code' => 'afpId', 'name' => 'AFP', 'section' => 'entities'],
        ['code' => 'ccfId', 'name' => 'CCF', 'section' => 'entities'],
        ['code' => 'layoffId', 'name' => 'Cesantías', 'section' => 'entities'],
    ],
    'document_categories' => [
        [
            'code' => 'identificacion',
            'name' => 'Identificación',
            'types' => [
                ['code' => 'cedula', 'name' => 'Cédula de Ciudadanía', 'has_expiration' => false],
                ['code' => 'contrasenaCedula', 'name' => 'Contraseña de Cédula', 'has_expiration' => false],
                ['code' => 'tarjetaIdentidad', 'name' => 'Tarjeta de Identidad', 'has_expiration' => false],
                ['code' => 'libretaMilitar', 'name' => 'Libreta Militar', 'has_expiration' => false],
                ['code' => 'licenciaConduccion', 'name' => 'Licencia de Conducción', 'has_expiration' => false],
                ['code' => 'antecedentesJudiciales', 'name' => 'Antecedentes / Certificado Judicial', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'identificacionFamiliar',
            'name' => 'Identificación Familiar',
            'types' => [
                ['code' => 'documentoIdentidadConyuge', 'name' => 'Documento de Identidad Cónyuge', 'has_expiration' => false],
                ['code' => 'registroCivilHijos', 'name' => 'Registro Civil de Hijos', 'has_expiration' => false],
                ['code' => 'documentosGrupoFamiliar', 'name' => 'Documentos del Grupo Familiar', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'hojaVidaSeleccion',
            'name' => 'Hoja de Vida y Selección',
            'types' => [
                ['code' => 'hojaVida', 'name' => 'Hoja de Vida', 'has_expiration' => false],
                ['code' => 'cartaPresentacion', 'name' => 'Carta de Presentación', 'has_expiration' => false],
                ['code' => 'referenciasLaborales', 'name' => 'Referencias Laborales', 'has_expiration' => false],
                ['code' => 'ofertaLaboral', 'name' => 'Oferta Laboral', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'contratacion',
            'name' => 'Contratación',
            'types' => [
                ['code' => 'contrato', 'name' => 'Contrato Laboral', 'has_expiration' => false],
                ['code' => 'contratoAprendizaje', 'name' => 'Contrato de Aprendizaje', 'has_expiration' => false],
                ['code' => 'convenioPasantia', 'name' => 'Convenio de Pasantía', 'has_expiration' => false],
                ['code' => 'otrosiContractual', 'name' => 'Otrosí Contractual', 'has_expiration' => false],
                ['code' => 'cesionContrato', 'name' => 'Cesión de Contrato', 'has_expiration' => false],
                ['code' => 'actaSuspensionContrato', 'name' => 'Acta de Suspensión de Contrato', 'has_expiration' => false],
                ['code' => 'actaMutuoAcuerdo', 'name' => 'Acta de Mutuo Acuerdo', 'has_expiration' => false],
                ['code' => 'autorizacionTratamientoDatos', 'name' => 'Autorización Tratamiento de Datos Personales', 'has_expiration' => false],
                ['code' => 'clausulaAdicionalContrato', 'name' => 'Cláusula Adicional de Contrato', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'seguridadSocialBeneficios',
            'name' => 'Seguridad Social y Beneficios',
            'types' => [
                ['code' => 'afiliacionSeguridadSocial', 'name' => 'Afiliación Seguridad Social', 'has_expiration' => false],
                ['code' => 'certificadoBancario', 'name' => 'Certificación Bancaria', 'has_expiration' => false],
                ['code' => 'cesantias', 'name' => 'Cesantías', 'has_expiration' => false],
                ['code' => 'pensiones', 'name' => 'Pensiones', 'has_expiration' => false],
                ['code' => 'polizaVidaGrupo', 'name' => 'Póliza Vida Grupo', 'has_expiration' => false],
                ['code' => 'documentoDianRut', 'name' => 'Documento DIAN / RUT', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'nominaNovedades',
            'name' => 'Nómina y Novedades',
            'types' => [
                ['code' => 'solicitudVacaciones', 'name' => 'Solicitud de Vacaciones', 'has_expiration' => false],
                ['code' => 'registroVacaciones', 'name' => 'Registro de Vacaciones', 'has_expiration' => false],
                ['code' => 'incapacidadMedica', 'name' => 'Incapacidad Médica', 'has_expiration' => false],
                ['code' => 'permisoLaboral', 'name' => 'Permiso Laboral', 'has_expiration' => false],
                ['code' => 'novedadNomina', 'name' => 'Novedad de Nómina', 'has_expiration' => false],
                ['code' => 'licenciaMaternidadPaternidad', 'name' => 'Licencia de Maternidad / Paternidad', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'sst',
            'name' => 'Seguridad y Salud en el Trabajo (SST)',
            'types' => [
                ['code' => 'examenMedico', 'name' => 'Examen Médico Ocupacional', 'has_expiration' => false],
                ['code' => 'examenMedicoIngreso', 'name' => 'Examen Médico de Ingreso', 'has_expiration' => false],
                ['code' => 'examenMedicoPeriodico', 'name' => 'Examen Médico Periódico', 'has_expiration' => false],
                ['code' => 'induccionSst', 'name' => 'Inducción SST', 'has_expiration' => false],
                ['code' => 'reinduccionSst', 'name' => 'Reinducción SST', 'has_expiration' => false],
                ['code' => 'evaluacionInduccion', 'name' => 'Evaluación de Inducción', 'has_expiration' => false],
                ['code' => 'licenciaSst', 'name' => 'Licencia SST', 'has_expiration' => false],
                ['code' => 'certificadoAlturas', 'name' => 'Certificado Trabajo Seguro en Alturas', 'has_expiration' => false],
                ['code' => 'capacitacionSeguridadVial', 'name' => 'Capacitación Seguridad Vial', 'has_expiration' => false],
                ['code' => 'capacitacionPrimerosAuxilios', 'name' => 'Capacitación Primeros Auxilios', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'educacionFormacion',
            'name' => 'Educación y Formación',
            'types' => [
                ['code' => 'diplomaBachiller', 'name' => 'Diploma Bachiller', 'has_expiration' => false],
                ['code' => 'actaGrado', 'name' => 'Acta de Grado', 'has_expiration' => false],
                ['code' => 'tituloProfesional', 'name' => 'Título Profesional', 'has_expiration' => false],
                ['code' => 'tituloTecnicoTecnologo', 'name' => 'Título Técnico / Tecnólogo', 'has_expiration' => false],
                ['code' => 'certificadoCurso', 'name' => 'Certificado de Curso', 'has_expiration' => false],
                ['code' => 'certificadoCompetenciaLaboral', 'name' => 'Certificado de Competencia Laboral', 'has_expiration' => false],
                ['code' => 'certificadoSena', 'name' => 'Certificado SENA', 'has_expiration' => false],
                ['code' => 'diplomado', 'name' => 'Diplomado', 'has_expiration' => false],
                ['code' => 'certificadoEstudios', 'name' => 'Constancia de Estudios', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'desempenoDesarrollo',
            'name' => 'Desempeño y Desarrollo',
            'types' => [
                ['code' => 'evaluacionDesempeno', 'name' => 'Evaluación de Desempeño', 'has_expiration' => false],
                ['code' => 'certificadoCapacitacion', 'name' => 'Certificado de Capacitación', 'has_expiration' => false],
                ['code' => 'ascensoCambioCargo', 'name' => 'Ascenso o Cambio de Cargo', 'has_expiration' => false],
                ['code' => 'aumentoSalarial', 'name' => 'Aumento Salarial', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'disciplinarioCumplimiento',
            'name' => 'Disciplinario y Cumplimiento',
            'types' => [
                ['code' => 'memorando', 'name' => 'Memorando', 'has_expiration' => false],
                ['code' => 'llamadoAtencion', 'name' => 'Llamado de Atención', 'has_expiration' => false],
                ['code' => 'citacion', 'name' => 'Citación', 'has_expiration' => false],
                ['code' => 'actaAdministrativa', 'name' => 'Acta Administrativa', 'has_expiration' => false],
                ['code' => 'compromisoLaboral', 'name' => 'Compromiso Laboral', 'has_expiration' => false],
                ['code' => 'actaDescargos', 'name' => 'Acta de Descargos', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
        [
            'code' => 'egreso',
            'name' => 'Egreso',
            'types' => [
                ['code' => 'cartaRenuncia', 'name' => 'Carta de Renuncia', 'has_expiration' => false],
                ['code' => 'terminacionContrato', 'name' => 'Terminación de Contrato', 'has_expiration' => false],
                ['code' => 'acuerdoTerminacion', 'name' => 'Acuerdo de Terminación', 'has_expiration' => false],
                ['code' => 'liquidacionLaboral', 'name' => 'Liquidación Laboral', 'has_expiration' => false],
                ['code' => 'certificadoLaboral', 'name' => 'Certificación Laboral', 'has_expiration' => false],
                ['code' => 'pazYSalvo', 'name' => 'Paz y Salvo', 'has_expiration' => false],
                ['code' => 'paqueteEgreso', 'name' => 'Paquete de Egreso', 'has_expiration' => false],
                ['code' => 'otro', 'name' => 'Otro', 'has_expiration' => false],
            ],
        ],
    ],
];
