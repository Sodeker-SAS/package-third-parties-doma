/**
 * Presentación de los datos de un tercero en la ficha: funciones puras, sin
 * Vue ni peticiones al servidor.
 */

/** Estados del tercero: '1' activo, '0' inactivo y '2' incompleto. */
const THIRD_PARTY_STATUSES = {
    1: { label: 'Activo', class: 'bg-success-subtle text-success' },
    0: { label: 'Inactivo', class: 'bg-danger-subtle text-danger' },
    2: { label: 'Incompleto', class: 'bg-warning-subtle text-warning' },
};

/** Responsabilidad IVA: catálogo fijo. '0' es "Sin asignar" y se trata como sin dato. */
const VAT_RESPONSIBILITIES = {
    1: 'Responsable de IVA',
    2: 'No responsable de IVA',
};

/** Texto vacío (o solo espacios). */
export function isBlank(value) {
    return value === null || value === undefined || String(value).trim() === '';
}

export function thirdPartyStatus(status) {
    return THIRD_PARTY_STATUSES[status] ?? { label: 'Desconocido', class: 'bg-secondary-subtle text-secondary' };
}

export function vatResponsibilityLabel(value) {
    if (isBlank(value) || Number(value) === 0) {
        return '';
    }
    return VAT_RESPONSIBILITIES[value] ?? '';
}

/** Iniciales del nombre para el avatar: las dos primeras palabras. */
export function thirdPartyInitials(name) {
    const words = String(name ?? '').trim().split(/\s+/).filter(Boolean);
    return words.slice(0, 2).map((word) => word.charAt(0).toUpperCase()).join('') || '?';
}

/**
 * Iniciales de una persona natural para el avatar: las del primer nombre y el
 * primer apellido, que siempre son obligatorios. Mientras se digitan, la que haya.
 */
export function naturalPersonInitials(firstName, firstLastName) {
    return [firstName, firstLastName]
        .map((value) => String(value ?? '').trim().charAt(0).toUpperCase())
        .join('');
}

/**
 * Iniciales del avatar de un tercero guardado: la persona natural, por su primer
 * nombre y su primer apellido; la razón social o el nombre libre, por las dos
 * primeras palabras.
 */
export function thirdPartyAvatarInitials(thirdParty = {}) {
    const naturalPerson = isBlank(thirdParty.companyName)
        && (!isBlank(thirdParty.firstName) || !isBlank(thirdParty.firstLastName));
    return naturalPerson
        ? naturalPersonInitials(thirdParty.firstName, thirdParty.firstLastName)
        : thirdPartyInitials(thirdParty.fullName);
}

/** Número de identificación con su DV, sin separadores de miles: 900412318-4. */
export function identificationWithDv(identificationNumber, dv) {
    return [identificationNumber, dv].filter((value) => !isBlank(value)).join('-');
}

/** Tipos de tercero: el backend los manda en un texto separado por comas. */
export function thirdPartyTypeList(value) {
    if (Array.isArray(value)) {
        return value.filter((item) => !isBlank(item));
    }
    return String(value ?? '').split(',').map((item) => item.trim()).filter(Boolean);
}

/** Teléfono con su indicativo, o vacío si no hay número. */
export function phoneWithCode(code, number) {
    return isBlank(number) ? '' : [code, number].filter((value) => !isBlank(value)).join(' ');
}

/** Fecha `AAAA-MM-DD` como «05 mar 2026»; vacío si no hay. */
export function formatDisplayDate(value) {
    if (isBlank(value)) return '';
    const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
    return Number.isNaN(date.getTime())
        ? String(value)
        : date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
}
