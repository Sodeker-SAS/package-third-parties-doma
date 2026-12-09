/**
 * Qué exige un tercero según sus tipos tercero, con el catálogo de formularios
 * (DOMA-183). Nada fijo en el código: lo dicen el catálogo y los tipos.
 *
 * - `thirdPartyTypes`: los tipos de la empresa, cada uno con `forms` (códigos de
 *   los formularios que pide) y `requiredFields` (campos que exige en ellos).
 * - `thirdPartyForms`: el catálogo de formularios, cada uno con `kind`
 *   (core / shared / extension) y sus campos.
 *
 * Todo campo es opcional salvo que un tipo lo exija. Un tercero tiene los
 * formularios `core` más los que piden sus tipos y exige la unión de lo que
 * exigen sus tipos. Sin tipos es un tercero base: solo los `core`.
 *
 * Los campos que dependen de otro dato del formulario (número de
 * identificación, DV, nombres, razón social, lugar de expedición,
 * departamento y ciudad) no son configurables: se derivan del tipo de
 * identificación y del país.
 */

/** Códigos de los formularios que conoce el paquete. */
export const THIRD_PARTY_FORMS = Object.freeze({
    basic: 'basic',
    taxProfile: 'taxProfile',
});

/** Campos raíz configurables del formulario base y del perfil tributario. */
export const REQUIRABLE_FIELDS = Object.freeze([
    'identificationTypeId',
    'countryId',
    'legislationTypeId',
    'vatResponsibility',
    'address',
    'phoneNumber',
    'emails',
    'taxRegimeTypeId',
]);

/** Normaliza el valor del multi-select de tipos de tercero a arreglo. */
export function toThirdPartyTypeIdArray(raw) {
    if (Array.isArray(raw)) {
        return [...raw];
    }
    if (raw === '' || raw === null || raw === undefined) {
        return [];
    }
    return [raw];
}

/** Requisitos en falso: base cuando aún no hay nada exigido. */
export function emptyThirdPartyRequirements() {
    return Object.fromEntries(REQUIRABLE_FIELDS.map((field) => [field, false]));
}

/** Tipos elegidos, tal como llegan del catálogo. */
export function selectedThirdPartyTypes(selectedTypeIds, thirdPartyTypes) {
    const keys = new Set(toThirdPartyTypeIdArray(selectedTypeIds).map(String));
    return (thirdPartyTypes || []).filter((type) => keys.has(String(type?.id)));
}

/** El tipo tercero pide el formulario `formCode`. */
export function thirdPartyTypeHasForm(type, formCode) {
    return Array.isArray(type?.forms) && type.forms.includes(formCode);
}

/**
 * Códigos de los formularios de un tercero: los `core` que aplican más los que
 * piden sus tipos.
 */
export function thirdPartyFormCodes(selectedTypeIds, thirdPartyTypes, thirdPartyForms = []) {
    const codes = new Set((thirdPartyForms || []).filter((form) => form.kind === 'core').map((form) => form.code));
    codes.add(THIRD_PARTY_FORMS.basic);
    selectedThirdPartyTypes(selectedTypeIds, thirdPartyTypes).forEach((type) => {
        (type.forms || []).forEach((code) => codes.add(code));
    });
    return codes;
}

/** Algún tipo elegido pide el formulario `formCode`. */
export function selectedTypesHaveForm(selectedTypeIds, thirdPartyTypes, formCode) {
    return selectedThirdPartyTypes(selectedTypeIds, thirdPartyTypes).some((type) => thirdPartyTypeHasForm(type, formCode));
}

/**
 * Campos obligatorios del tercero: `{ campo: true }`, con los campos raíz de
 * siempre en `false` si no se exigen.
 *
 * @param {Array|string|number} selectedTypeIds ids de los tipos elegidos
 * @param {Array<Object>} thirdPartyTypes tipos con `forms` y `requiredFields`
 * @param {Array<Object>} thirdPartyForms formularios del catálogo
 * @returns {Record<string, boolean>}
 */
export function resolveThirdPartyRequirements(selectedTypeIds, thirdPartyTypes, thirdPartyForms = []) {
    const requirements = emptyThirdPartyRequirements();

    selectedThirdPartyTypes(selectedTypeIds, thirdPartyTypes)
        .forEach((type) => (type.requiredFields || []).forEach((field) => { requirements[field] = true; }));

    return requirements;
}
