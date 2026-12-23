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
