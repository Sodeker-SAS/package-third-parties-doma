/**
 * Extensión Empleado (formulario `employees` del catálogo): estado del bloque
 * `form.extensions.employees`, secciones y validación de obligatorios. Los
 * obligatorios salen del catálogo (campos base del formulario y los que exige
 * cada tipo); fecha de nacimiento, género y tipo de sangre los exige siempre la tabla.
 */
export const EMPLOYEES_FORM = 'employees';

export const ALWAYS_REQUIRED = ['birthDate', 'genderId', 'bloodTypeId'];

/**
 * Tipo tercero de cada entidad del colaborador. Espejo de
 * `Sodeker\ThirdParties\Employees\Contracts\EmployeeEntityThirdPartyType` (PHP): son
 * tipos base que Suite crea con estos códigos en todas las empresas.
 */
export const EMPLOYEE_ENTITY_TYPES = Object.freeze({
    BANK: 'BANCO',
    EPS: 'EPS',
    ARL: 'ARL',
    AFP: 'AFP',
    CCF: 'CCF',
    SEVERANCE: 'CESANTIAS',
});

/** El banco solo lista terceros de tipo Banco. */
export const BANK_TYPE = EMPLOYEE_ENTITY_TYPES.BANK;

/**
 * Entidades de seguridad social: campo del tercero, de su fecha de afiliación y tipo
 * tercero que lista (cada campo solo ofrece terceros de su tipo base).
 */
export const SOCIAL_SECURITY = [
    { key: 'eps', label: 'EPS', description: 'Salud', field: 'epsId', date: 'affiliationDateEps', type: EMPLOYEE_ENTITY_TYPES.EPS },
    { key: 'arl', label: 'ARL', description: 'Riesgos Laborales', field: 'arlId', date: 'affiliationDateArl', type: EMPLOYEE_ENTITY_TYPES.ARL },
    { key: 'afp', label: 'AFP', description: 'Pensión', field: 'afpId', date: 'affiliationDateAfp', type: EMPLOYEE_ENTITY_TYPES.AFP },
    { key: 'ccf', label: 'CCF', description: 'Caja Compensación', field: 'ccfId', date: 'affiliationDateCcf', type: EMPLOYEE_ENTITY_TYPES.CCF },
    { key: 'layoff', label: 'Cesantías', description: 'Fondo Cesantías', field: 'layoffId', date: 'affiliationDateLayoff', type: EMPLOYEE_ENTITY_TYPES.SEVERANCE },
];

export const EMPLOYEE_SECTIONS = [
    {
        key: 'personal',
        label: 'Datos Personales',
        description: 'Nacimiento, sangre y tallas',
        icon: 'ri-user-heart-line',
        // Fecha de nacimiento, género y tipo de sangre son siempre obligatorios.
        required: true,
        fields: ['birthDate', 'genderId', 'bloodTypeId', 'costCenterCode', 'payrollEmail', 'pants', 'shirts', 'shoes', 'sizesDate'],
    },
    {
        key: 'entities',
        label: 'Entidades',
        description: 'Pago y seguridad social',
        icon: 'ri-bank-line',
        fields: ['bankId', 'accountTypeId', 'accountNumber', 'epsId', 'arlId', 'affiliationDateArl', 'levelArl', 'afpId', 'ccfId', 'layoffId'],
    },
    { key: 'family', label: 'Familiares', description: 'Grupo familiar y beneficiarios', icon: 'ri-group-line', fields: ['familyMembers'] },
];

let sequence = 0;
const uid = () => `family-${Date.now().toString(36)}-${(sequence += 1)}`;

/** Estado inicial, o el guardado (`toFormState` del backend). */
export function createEmployeeState(initial = null) {
    const base = {
        uuid: null,
        birthDate: '', genderId: '', bloodTypeId: '', payrollEmail: '', costCenterCode: '',
        bankId: '', accountTypeId: '', accountNumber: '',
        epsId: '', affiliationDateEps: '', arlId: '', affiliationDateArl: '', levelArl: '',
        afpId: '', affiliationDateAfp: '', ccfId: '', affiliationDateCcf: '', layoffId: '', affiliationDateLayoff: '',
        contributingTypeId: '', contributingSubTypeId: '',
        pants: '', shirts: '', shoes: '', sizesDate: '',
        familyMembers: [],
        labels: {},
        /** Opción elegida en cada selector con búsqueda (banco, entidades, centro de costos). */
        selected: {},
    };
    if (!initial || typeof initial !== 'object') return base;
    return {
        ...base,
        ...initial,
        labels: { ...(initial.labels ?? {}) },
        selected: { ...(initial.selected ?? {}) },
        familyMembers: (initial.familyMembers ?? []).map((member) => ({ ...createFamilyMember(), ...member, uid: uid() })),
    };
}

export function createFamilyMember() {
    return { uid: uid(), uuid: null, identification: '', fullName: '', kinship: '', genderId: '', phone: '', birthDate: '', isEpsBeneficiary: false, isCcfBeneficiary: false };
}

const blank = (value) => value === '' || value === null || value === undefined;

/**
 * Errores de la extensión: `{ 'employees.<campo>': true }` con los obligatorios
 * vacíos y los familiares incompletos.
 */
export function validateEmployeeState(state, requirements = {}) {
    const errors = {};
    if (!state) return errors;
    const required = new Set([...ALWAYS_REQUIRED, ...Object.keys(requirements).filter((field) => requirements[field])]);
    EMPLOYEE_SECTIONS.flatMap((section) => section.fields).forEach((field) => {
        if (field !== 'familyMembers' && required.has(field) && blank(state[field])) errors[`${EMPLOYEES_FORM}.${field}`] = true;
    });
    // Fecha de afiliación sin su entidad: falta la entidad, sea o no obligatoria.
    SOCIAL_SECURITY.forEach((entity) => {
        if (!blank(state[entity.date]) && blank(state[entity.field])) errors[`${EMPLOYEES_FORM}.${entity.field}`] = true;
    });
    if ((state.familyMembers ?? []).some((member) => blank(member.identification) || blank(member.fullName) || blank(member.kinship))) {
        errors[`${EMPLOYEES_FORM}.familyMembers`] = true;
    }
    return errors;
}

/** Bloque listo para enviar: sin identificadores locales ni nombres de pantalla. */
export function employeePayload(state) {
    if (!state) return null;
    const { labels, selected, ...data } = state;
    return { ...data, familyMembers: (data.familyMembers ?? []).map(({ uid: _uid, kinshipLabel, ...member }) => member) };
}
