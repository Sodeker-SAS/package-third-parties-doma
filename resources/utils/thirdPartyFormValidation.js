/**
 * Validación del formulario del tercero en el navegador (espejo de
 * ResolveThirdPartyWebFormRulesService): obligatorios según el catálogo de
 * formularios y tipos, formato del DV y limpieza antes de guardar. Igual en todas
 * las apps (DOMA-183).
 */
import { isValidDv } from './thirdPartyDv.js';
import { useFetchPetition } from '../composables/useFetchPetition.js';
import { resolveThirdPartyRequirements } from './thirdPartyTypeRequirements.js';

const { fetchPetition } = useFetchPetition();

import {
    COLOMBIA_COUNTRY_CODE,
    IDENTIFICATION_CODE_NIT,
    IDENTIFICATION_CODE_CITIZEN_ID,
    IDENTIFICATION_NUMBER_MAX_LENGTH,
    isColombiaCountry,
    hasIdentificationTypeSelected,
    usesOpenFullName,
    resolveIdentificationTypeCode,
    isNitIdentificationType,
    isCitizenIdIdentificationType,
    allowsAlphanumericIdentificationNumber,
    sanitizeIdentificationNumber,
    shouldRequireIssuanceCity,
} from './thirdPartyIdentification.js';

export {
    COLOMBIA_COUNTRY_CODE,
    IDENTIFICATION_CODE_NIT,
    IDENTIFICATION_CODE_CITIZEN_ID,
    IDENTIFICATION_NUMBER_MAX_LENGTH,
    isColombiaCountry,
    hasIdentificationTypeSelected,
    usesOpenFullName,
    resolveIdentificationTypeCode,
    isNitIdentificationType,
    isCitizenIdIdentificationType,
    allowsAlphanumericIdentificationNumber,
    sanitizeIdentificationNumber,
    shouldRequireIssuanceCity,
};

function isSelectIdZeroInvalid(value) {
    return value === 0 || value === '0';
}

function multiSelectHasZeroInvalidId(arr) {
    return Array.isArray(arr) && arr.some((id) => id === 0 || id === '0');
}

function isBlank(value) {
    return value === null || value === undefined || String(value).trim() === '';
}

function hasSelectValue(value) {
    if (value === '' || value === null || value === undefined) return false;
    return !isSelectIdZeroInvalid(value);
}

/**
 * Comprueba en servidor si el número de identificación ya existe.
 * @returns {Promise<boolean>} true si ya existe
 */
export async function checkThirdPartyIdentificationExists(identificationNumber, thirdPartyId, url = '/third-parties/validate-identification-number') {
    if (!identificationNumber || String(identificationNumber).trim() === '') {
        return false;
    }
    try {
        const response = await fetchPetition(url, {
            method: 'POST',
            body: [identificationNumber, thirdPartyId ?? null],
        });
        return !!response.data?.exists;
    } catch (error) {
        console.error('Error validando número de identificación:', error);
        return false;
    }
}

/**
 * Igual que `checkThirdPartyIdentificationExists`, pero devuelve también el
 * tercero que ya tiene la identificación (`{ uuid, searchName, types, … }`),
 * para ofrecer usarlo o ir a él. Sin respuesta, `{ exists: false, thirdParty: null }`.
 */
export async function findThirdPartyByIdentification(identificationNumber, thirdPartyId, url = '/third-parties/validate-identification-number') {
    if (!identificationNumber || String(identificationNumber).trim() === '') {
        return { exists: false, thirdParty: null };
    }
    try {
        const response = await fetchPetition(url, {
            method: 'POST',
            body: [identificationNumber, thirdPartyId ?? null],
        });
        return { exists: !!response.data?.exists, thirdParty: response.data?.thirdParty ?? null };
    } catch (error) {
        console.error('Error validando número de identificación:', error);
        return { exists: false, thirdParty: null };
    }
}

/** Limpia espacios en campos del tercero antes de validar/guardar. */
export function cleanThirdPartyFormSpaces(form) {
    const fieldsToClean = ['identificationNumber', 'dv', 'phoneNumber', 'contactPhoneNumber'];
    fieldsToClean.forEach((field) => {
        if (form[field] && typeof form[field] === 'string') {
            form[field] = form[field].replace(/\s+/g, '');
        }
    });
}

/**
 * Campos obligatorios vacíos.
 *
 * Dos niveles de reglas:
 *
 *  1. Configurables — los que dice el catálogo de formularios: los base de cada
 *     formulario del tercero y los que exige cada tipo (unión). Ver
 *     useThirdPartyTypeRequirements.js (lo resuelve @doma-third-parties).
 *  2. Derivadas y NO configurables — dependen de otro dato ya diligenciado:
 *     - Con tipo de identificación: número siempre; DV y razón social si es NIT;
 *       nombres y apellidos si no lo es; lugar de expedición salvo NIT/Pasaporte/
 *       Documento de extranjero.
 *     - Sin tipo de identificación: campo libre Nombre / Razón Social (full_name).
 *     - Con país Colombia: departamento y ciudad.
 *
 * Tipos Tercero: sin tipos es un tercero base, de uso genérico, y solo aplican
 * las reglas derivadas. Eso solo lo permite el módulo Terceros de Suite; en los
 * demás módulos (`requireType`) el tercero lleva al menos uno de sus tipos (los
 * de `thirdPartyTypes`).
 *
 * @returns {Record<string, true>}
 */
export function collectThirdPartyRequiredFieldErrors(form, options = {}) {
    const identificationTypes = options.identificationTypes ?? [];
    const countries = options.countries ?? [];
    const thirdPartyTypes = options.thirdPartyTypes ?? [];
    const thirdPartyForms = options.thirdPartyForms ?? [];
    const e = {};

    // ── Tipos Tercero: opcionales solo en Suite (sin tipos es un tercero base) ─
    const selectedTypes = Array.isArray(form.thirdPartyTypesId) ? form.thirdPartyTypesId : [];
    if (multiSelectHasZeroInvalidId(selectedTypes)) {
        e.thirdPartyTypesId = true;
        return e;
    }
    if (options.requireType) {
        const offered = new Set(thirdPartyTypes.map((type) => String(type.id)));
        if (!selectedTypes.some((id) => offered.has(String(id)))) {
            e.thirdPartyTypesId = true;
        }
    }

    const req = resolveThirdPartyRequirements(selectedTypes, thirdPartyTypes, thirdPartyForms);

    // ── Identificación ───────────────────────────────────────────────────────
    const hasIdentificationType = hasIdentificationTypeSelected(form);

    if (req.identificationTypeId && !hasIdentificationType) {
        e.identificationTypeId = true;
    }

    if (hasIdentificationType) {
        if (isBlank(form.identificationNumber)) e.identificationNumber = true;

        if (isNitIdentificationType(form, identificationTypes)) {
            if (isBlank(form.dv)) e.dv = true;
            if (isBlank(form.companyName)) e.companyName = true;
        } else {
            if (isBlank(form.firstName)) e.firstName = true;
            if (isBlank(form.firstLastName)) e.firstLastName = true;
        }

        if (shouldRequireIssuanceCity(form, identificationTypes) && !hasSelectValue(form.issuanceCityId)) {
            e.issuanceCityId = true;
        }
    } else if (isBlank(form.fullName)) {
        e.fullName = true;
    }

    // ── Ubicación ────────────────────────────────────────────────────────────
    const hasCountry = hasSelectValue(form.countryId);

    if (req.countryId && !hasCountry) {
        e.countryId = true;
    }
    if (hasCountry && isColombiaCountry(form.countryId, countries)) {
        if (!hasSelectValue(form.regionId)) e.regionId = true;
        if (!hasSelectValue(form.cityId)) e.cityId = true;
    }

    // ── Campos configurables ─────────────────────────────────────────────────
    if (req.address && isBlank(form.address)) e.address = true;
    if (req.phoneNumber && isBlank(form.phoneNumber)) e.phoneNumber = true;
    if (req.legislationTypeId && !hasSelectValue(form.legislationTypeId)) e.legislationTypeId = true;

    const vr = form.vatResponsibility;
    if (req.vatResponsibility && (!hasSelectValue(vr) || vr === '0' || vr === 0)) {
        e.vatResponsibility = true;
    }

    // El régimen es multi-select: si lo exigen debe traer al menos uno, y en
    // cualquier caso no puede incluir el id 0 de "Sin asignar".
    const regimes = form.taxRegimeTypeId;
    const regimesEmpty = !Array.isArray(regimes) || regimes.length === 0;
    if (req.taxRegimeTypeId && regimesEmpty) {
        e.taxRegimeTypeId = true;
    } else if (!regimesEmpty && multiSelectHasZeroInvalidId(regimes)) {
        e.taxRegimeTypeId = true;
    }

    return e;
}

/**
 * Formato / DV / correos (mismas reglas que ThirdParties Create/Edit).
 * @returns {Record<string, true>}
 */
export function collectThirdPartyFormatFieldErrors(form, identificationTypes = []) {
    const e = {};

    if (isNitIdentificationType(form, identificationTypes)) {
        // NIT: el DV es obligatorio y debe cuadrar con el número.
        if (!isValidDv(form.identificationNumber, form.dv)) e.dv = true;
    } else if (isCitizenIdIdentificationType(form, identificationTypes)) {
        // Cédula: el DV es opcional, pero si se digitó debe ser válido.
        const dvVal = isBlank(form.dv) ? null : form.dv;
        if (dvVal !== null && !isValidDv(form.identificationNumber, dvVal)) {
            e.dv = true;
        }
    }

    return e;
}

/** Normaliza campos condicionales antes del POST/PUT del tercero. */
export function applyThirdPartyPayloadCleanup(form, countries = [], identificationTypes = []) {
    // Sin tipo de identificación: manda el nombre libre y no hay nada que derivar.
    if (usesOpenFullName(form)) {
        form.identificationTypeId = null;
        form.dv = null;
        form.companyName = null;
        form.firstName = '';
        form.otherName = '';
        form.firstLastName = '';
        form.secondLastName = '';
        form.issuanceCityId = null;

        if (!isColombiaCountry(form.countryId, countries)) {
            form.regionId = null;
            form.cityId = null;
        }
        if (form.contactPhoneNumber == '' || form.contactPhoneNumber == null) {
            form.contactPhoneCode = null;
        }
        return;
    }

    // Con tipo de identificación el backend arma full_name desde nombres o razón
    // social: el valor del campo libre no aplica.
    form.fullName = null;

    if (isNitIdentificationType(form, identificationTypes)) {
        // Persona jurídica: no hay nombres personales.
        form.firstName = '';
        form.otherName = '';
        form.firstLastName = '';
        form.secondLastName = '';
    } else if (isCitizenIdIdentificationType(form, identificationTypes)) {
        // Cédula: conserva el DV si se digitó; nunca hay razón social.
        if (isBlank(form.dv)) {
            form.dv = null;
        }
        form.companyName = null;
    } else {
        form.dv = null;
        form.companyName = null;
    }

    if (!isColombiaCountry(form.countryId, countries)) {
        form.regionId = null;
        form.cityId = null;
    }

    if (form.contactPhoneNumber == '' || form.contactPhoneNumber == null) {
        form.contactPhoneCode = null;
    }
}

/**
 * Validación completa del tercero para envío (p. ej. módulo Empresa).
 * No muestra alertas: la página decide el mensaje según errorType.
 */
export async function validateThirdPartyForm(form, options = {}) {
    const identificationTypes = options.identificationTypes ?? [];
    const countries = options.countries ?? [];
    const thirdPartyTypes = options.thirdPartyTypes ?? [];
    const thirdPartyForms = options.thirdPartyForms ?? [];

    if (options.identificationNumberExists === true) {
        return { isValid: false, errors: {}, errorType: 'duplicate' };
    }

    const existsYet = await checkThirdPartyIdentificationExists(
        form.identificationNumber,
        form.id ?? null,
        options.validateIdentificationUrl,
    );
    if (existsYet) {
        return { isValid: false, errors: {}, errorType: 'duplicate' };
    }

    const requiredErrors = collectThirdPartyRequiredFieldErrors(form, { identificationTypes, countries, thirdPartyTypes, thirdPartyForms });
    if (Object.keys(requiredErrors).length > 0) {
        return { isValid: false, errors: requiredErrors, errorType: 'required' };
    }

    const formatErrors = collectThirdPartyFormatFieldErrors(form, identificationTypes);
    if (Object.keys(formatErrors).length > 0) {
        return { isValid: false, errors: formatErrors, errorType: 'format' };
    }

    return { isValid: true, errors: {}, errorType: null };
}
