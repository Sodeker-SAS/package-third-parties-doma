/**
 * Dígito de verificación DIAN (módulo 11) del NIT y la cédula.
 */
const WEIGHTS = [3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71];

/** DV calculado, o null si el número no es numérico. */
export function computeDv(number) {
    const digits = String(number ?? '').trim();
    if (!digits || !/^\d+$/.test(digits)) return null;
    let sum = 0;
    for (let i = digits.length - 1, weight = 0; i >= 0; i--, weight++) {
        sum += parseInt(digits[i], 10) * WEIGHTS[weight];
    }
    const remainder = sum % 11;
    return remainder > 1 ? 11 - remainder : remainder;
}

/** El DV digitado coincide con el calculado (vacío se considera válido: lo obligatorio lo decide quien llama). */
export function isValidDv(number, dv) {
    if (dv === null || dv === '' || dv === undefined) return true;
    const expected = computeDv(number);
    return expected !== null && parseInt(dv, 10) === expected;
}
