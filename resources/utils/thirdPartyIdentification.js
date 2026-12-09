/**
 * Reglas de identificación y país del formulario de terceros: funciones puras,
 * sin Vue ni peticiones al servidor.
 *
 * Copia fiel de las funciones que usa ThirdPartyForm desde
 * Suite/resources/js/Composables/useThirdPartyFormValidation.js. La validación
 * al guardar (campos obligatorios, DV y número repetido en el servidor) sigue
 * en cada página.
 */

/**
 * Código DIAN de Colombia. Es un valor fijo (lo asigna la DIAN, no cambia) y
 * reemplaza al antiguo id fijo del país, que ya no es confiable. Ver seeder de
 * países (`CountrySeeder`): COLOMBIA => code '169'.
 */
export const COLOMBIA_COUNTRY_CODE = '169';

/**
 * Determina si el país seleccionado es Colombia resolviéndolo por su código
 * DIAN dentro del catálogo de países, en lugar de por un id fijo.
 */
export function isColombiaCountry(countryId, countries) {
    if (countryId === '' || countryId === null || countryId === undefined) {
        return false;
    }
    const colombia = (countries || []).find(
        (c) => String(c.code) === COLOMBIA_COUNTRY_CODE,
    );
    return colombia ? String(countryId) === String(colombia.id) : false;
}

function isSelectIdZeroInvalid(value) {
    return value === 0 || value === '0';
}

/**
 * Códigos DIAN de tipo de identificación. Son fijos (los asigna la DIAN) y
 * reemplazan a los ids del catálogo, que cambian entre tenants.
 * Ver IdentificationTypeSeeder.
 */
export const IDENTIFICATION_CODE_NIT = '31';
export const IDENTIFICATION_CODE_CITIZEN_ID = '13';

/**
 * Códigos cuyo número de identificación admite letras: 41 = Pasaporte,
 * 42 = Documento de identificación de extranjero. El resto son numéricos
 * (además, el DV de NIT y cédula se calcula sobre un número puro).
 */
const IDENTIFICATION_CODES_WITH_ALPHANUMERIC_NUMBER = ['41', '42'];

/** Longitud máxima del número: igual a shd_third_parties.identification_number. */
export const IDENTIFICATION_NUMBER_MAX_LENGTH = 20;

/**
 * Códigos que NO exigen lugar de expedición:
 * 31 = NIT, 41 = Pasaporte, 42 = Documento de identificación de extranjero.
 */
const IDENTIFICATION_CODES_WITHOUT_ISSUANCE_CITY = [IDENTIFICATION_CODE_NIT, '41', '42'];

/** Un select tiene valor real (ni vacío ni el id 0 de "Sin asignar"). */
function hasSelectValue(value) {
    if (value === '' || value === null || value === undefined) {
        return false;
    }
    return !isSelectIdZeroInvalid(value);
}

/** El formulario tiene un tipo de identificación elegido. */
export function hasIdentificationTypeSelected(form) {
    return hasSelectValue(form.identificationTypeId);
}

/**
 * Sin tipo de identificación no hay de dónde derivar el nombre: el formulario
 * abre un campo libre "Nombre / Razón Social" que alimenta full_name (y, junto
 * con el número de identificación si lo hay, search_name).
 */
export function usesOpenFullName(form) {
    return !hasIdentificationTypeSelected(form);
}

/** Código DIAN del tipo de identificación elegido, o null si no hay ninguno. */
export function resolveIdentificationTypeCode(form, identificationTypes) {
    if (!hasIdentificationTypeSelected(form)) {
        return null;
    }
    const type = (identificationTypes || []).find(
        (item) => String(item.id) === String(form.identificationTypeId),
    );
    const code = String(type?.code ?? '').trim();

    return code === '' ? null : code;
}

/** NIT: persona jurídica, exige DV y razón social. */
export function isNitIdentificationType(form, identificationTypes) {
    return resolveIdentificationTypeCode(form, identificationTypes) === IDENTIFICATION_CODE_NIT;
}

/** Cédula de ciudadanía: el DV es opcional, pero si se digita debe ser válido. */
export function isCitizenIdIdentificationType(form, identificationTypes) {
    return resolveIdentificationTypeCode(form, identificationTypes) === IDENTIFICATION_CODE_CITIZEN_ID;
}

/** El tipo elegido admite letras en el número de identificación. */
export function allowsAlphanumericIdentificationNumber(form, identificationTypes) {
    const code = resolveIdentificationTypeCode(form, identificationTypes);

    return code !== null && IDENTIFICATION_CODES_WITH_ALPHANUMERIC_NUMBER.includes(code);
}

/**
 * Normaliza lo digitado en el número de identificación: nunca espacios, y solo
 * dígitos salvo que el tipo admita alfanumérico. Las letras se pasan a mayúscula
 * (los pasaportes se registran así).
 */
export function sanitizeIdentificationNumber(value, allowsAlphanumeric) {
    const raw = String(value ?? '');
    const pattern = allowsAlphanumeric ? /[^0-9A-Za-z]/g : /[^0-9]/g;

    return raw.replace(pattern, '').toUpperCase();
}

export function shouldRequireIssuanceCity(form, identificationTypes) {
    const code = resolveIdentificationTypeCode(form, identificationTypes);
    if (code === null) {
        return false;
    }

    return !IDENTIFICATION_CODES_WITHOUT_ISSUANCE_CITY.includes(code);
}
