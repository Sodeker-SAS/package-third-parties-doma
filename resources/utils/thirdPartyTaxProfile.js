/**
 * Perfil tributario del tercero (DOMA-183): estado del bloque `taxProfile` del
 * formulario y utilidades. Las opciones (tres estados, residencia, IVA,
 * condiciones, regímenes ICA…) llegan del backend en `taxProfileOptions`; aquí no
 * hay listas fijas.
 *
 * Persona, IVA y legislación viajan en la raíz del tercero (`taxpayerTypeId`,
 * `vatResponsibility`, `legislationTypeId`); `taxRegimeTypeId` se mantiene con
 * las responsabilidades vigentes hoy, para la obligatoriedad.
 */

/** Sin determinar: nunca se lee como «no». */
export const UNDETERMINED = 'undetermined';

/** Largo de un código CIIU. */
export const CIIU_CODE_LENGTH = 4;

/** Opciones vacías, para pantallas que todavía no las pasan. */
export function emptyTaxProfileOptions() {
    return {
        triState: [],
        taxResidencyStatuses: [],
        vatResponsibilities: [],
        rutFormConcepts: [],
        activityTypes: [],
        responsibilitySources: [],
        municipalIcaRegimes: [],
        qualifications: [],
        incompatibilities: [],
        hasCiiuCatalog: false,
    };
}

/** Estado inicial del bloque `taxProfile`, o el de un tercero guardado (`toFormState` del backend). */
export function createTaxProfileState(initial = null) {
    const base = {
        effectiveDate: '',
        currentValidFrom: null,
        rutFormNumber: '',
        rutFormConcept: '',
        rutDocumentDate: '',
        rutGeneratedAt: '',
        incomeTaxFiler: UNDETERMINED,
        taxResidencyStatus: UNDETERMINED,
        taxResidenceCountryId: '',
        article383Option: UNDETERMINED,
        responsibilities: [],
        activities: [],
        qualifications: [],
        municipalProfiles: [],
        includesAdvanced: false,
    };
    if (!initial || typeof initial !== 'object') return base;

    const rows = (list, factory) => (Array.isArray(list) ? list.map((row) => ({ ...factory(), ...row, uid: newRowUid('row') })) : []);
    return {
        ...base,
        ...Object.fromEntries(Object.entries(initial).filter(([, value]) => value !== null && value !== undefined)),
        responsibilities: rows(initial.responsibilities, () => createResponsibility()),
        activities: rows(initial.activities, () => createActivity()),
        qualifications: rows(initial.qualifications, () => createQualification()),
        municipalProfiles: rows(initial.municipalProfiles, () => createMunicipalProfile()),
        includesAdvanced: false,
    };
}

/** Agrega al formulario el bloque `taxProfile` si no lo trae. */
export function ensureTaxProfile(form) {
    if (!form || typeof form !== 'object') return;
    if (!form.taxProfile || typeof form.taxProfile !== 'object') form.taxProfile = createTaxProfileState();
}

let rowSequence = 0;

/** Identificador local de una fila de lista. */
export function newRowUid(prefix) {
    rowSequence += 1;
    return `${prefix}-${Date.now().toString(36)}-${rowSequence}`;
}

const today = () => new Date().toISOString().slice(0, 10);

export function createResponsibility(taxRegimeTypeId = '') {
    return { uid: newRowUid('responsibility'), uuid: null, taxRegimeTypeId, validFrom: today(), validTo: '', source: 'rut', observations: '' };
}

export function createActivity(activityType = 'main') {
    return { uid: newRowUid('activity'), uuid: null, ciiuCode: '', description: '', activityType, startDate: '', endDate: '' };
}

export function createQualification() {
    return { uid: newRowUid('qualification'), uuid: null, qualificationCode: '', legalBasis: '', validFrom: '', validTo: '', observations: '' };
}

export function createMunicipalProfile() {
    return {
        uid: newRowUid('municipal'),
        uuid: null,
        cityId: '',
        isIcaTaxpayer: UNDETERMINED,
        isIcaWithholdingAgent: UNDETERMINED,
        isIcaSelfWithholder: UNDETERMINED,
        registrationNumber: '',
        regimeCode: '',
        validFrom: '',
        validTo: '',
        activities: [],
    };
}

export function createMunicipalActivity() {
    return { uid: newRowUid('ica-activity'), activityCode: '', description: '', isMain: false };
}

/** Vigente a una fecha (`AAAA-MM-DD`): sin inicio o ya empezó, y sin fin o no ha terminado. */
export function isValidAt(row, date = today(), from = 'validFrom', to = 'validTo') {
    const start = String(row?.[from] ?? '').slice(0, 10);
    const end = String(row?.[to] ?? '').slice(0, 10);
    return (!start || start <= date) && (!end || end >= date);
}

/** Ids de las responsabilidades vigentes hoy. */
export function currentResponsibilityIds(profile) {
    return (profile?.responsibilities ?? [])
        .filter((row) => row.taxRegimeTypeId && isValidAt(row))
        .map((row) => Number(row.taxRegimeTypeId));
}

/** Texto de una opción por su id; vacío si no hay valor. */
export function optionLabel(options, value) {
    if (value === '' || value === null || value === undefined) return '';
    return (options ?? []).find((option) => String(option.id) === String(value))?.description ?? '';
}

/** Ids elegidos de un multiselect, como arreglo. */
export function toIdArray(value) {
    if (Array.isArray(value)) return value.filter((id) => id !== '' && id !== null && id !== undefined);
    return value === '' || value === null || value === undefined ? [] : [value];
}

/** Solo dígitos, hasta `maxLength`. */
export function digitsOnly(value, maxLength) {
    return String(value ?? '').replace(/\D/g, '').slice(0, maxLength);
}

/** Bloque `taxProfile` listo para enviar: sin identificadores locales de fila. */
export function taxProfilePayload(profile) {
    if (!profile) return null;
    const clean = (rows) => (rows ?? []).map(({ uid, description, code, isCurrent, label, city, regimeLabel, activityTypeLabel, ...row }) => row);
    return {
        effectiveDate: profile.effectiveDate || null,
        rutFormNumber: profile.rutFormNumber || null,
        rutFormConcept: profile.rutFormConcept || null,
        rutDocumentDate: profile.rutDocumentDate || null,
        rutGeneratedAt: profile.rutGeneratedAt || null,
        incomeTaxFiler: profile.incomeTaxFiler || UNDETERMINED,
        taxResidencyStatus: profile.taxResidencyStatus || UNDETERMINED,
        taxResidenceCountryId: profile.taxResidenceCountryId || null,
        article383Option: profile.article383Option || UNDETERMINED,
        responsibilities: clean(profile.responsibilities).filter((row) => row.taxRegimeTypeId),
        activities: clean(profile.activities).filter((row) => row.ciiuCode),
        qualifications: clean(profile.qualifications).filter((row) => row.qualificationCode),
        municipalProfiles: clean(profile.municipalProfiles)
            .filter((row) => row.cityId)
            .map((row) => ({ ...row, activities: (row.activities ?? []).map(({ uid, ...activity }) => activity).filter((activity) => activity.activityCode) })),
    };
}
