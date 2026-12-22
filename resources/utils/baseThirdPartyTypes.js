/**
 * Códigos de los tipos tercero base: existen en todas las empresas con el mismo código,
 * nunca se borran ni se inactivan. Espejo de `Sodeker\ThirdParties\Catalog\Contracts\BaseThirdPartyType`
 * (PHP): si se agrega un tipo base, se agrega en los dos.
 *
 * Sirven para pedir terceros de uno o varios tipos al buscador de la app
 * (`thirdPartySearchUrl(url, [BASE_THIRD_PARTY_TYPES.CUSTOMER])`).
 */
export const BASE_THIRD_PARTY_TYPES = Object.freeze({
    CUSTOMER: 'CLIENTE',
    SUPPLIER: 'PROVEEDOR',
    EMPLOYEE: 'EMPLEADO',
    SALES_ADVISOR: 'COMERCIAL',
    RELATED_PARTY: 'PARTE_RELACIONADA',
    BANK: 'BANCO',
    EPS: 'EPS',
    ARL: 'ARL',
    AFP: 'AFP',
    CCF: 'CCF',
    SEVERANCE: 'CESANTIAS',
    DRIVER: 'CONDUCTOR',
    PROMOTER: 'PROMOTOR',
    REAL_ESTATE: 'INMOB',
    OWNER: 'PROPIETARIO',
});

/**
 * URL del buscador de terceros de la app limitada a uno o varios tipos (`?types[]=EPS`).
 * Sin tipos devuelve la URL tal cual. La ruta puede restringir más: el servidor solo
 * ofrece los tipos que la ruta permite.
 *
 * @param {string|null} url
 * @param {string[]} typeCodes
 * @returns {string|null}
 */
export function thirdPartySearchUrl(url, typeCodes = []) {
    if (!url || !typeCodes.length) return url;
    const query = typeCodes.map((code) => `types[]=${encodeURIComponent(code)}`).join('&');
    return `${url}${url.includes('?') ? '&' : '?'}${query}`;
}
