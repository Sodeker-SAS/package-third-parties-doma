/**
 * Ayudas del buscador de correos (AutocompleteCreatableInput): el avatar de cada
 * coincidencia y la sugerencia de «crear nuevo». Las usan la tabla de correos y el
 * correo de nómina del colaborador.
 */

const AVATAR_PALETTE = ['#e91e63', '#f4b400', '#4caf50', '#9c27b0', '#2196f3', '#009688', '#ff7043', '#5c6bc0'];

/** Inicial del avatar (estilo Outlook); '@' si no hay texto. */
export function emailAvatarInitial(email) {
    const first = String(email ?? '').trim().charAt(0);
    return first ? first.toUpperCase() : '@';
}

/** Color determinístico: el mismo correo siempre pinta igual. */
function emailAvatarColor(email) {
    const value = String(email ?? '');
    let hash = 0;
    for (let i = 0; i < value.length; i++) {
        hash = (hash * 31 + value.charCodeAt(i)) >>> 0;
    }
    return AVATAR_PALETTE[hash % AVATAR_PALETTE.length];
}

/** Versión «subtle» (como bg-*-subtle): fondo al 15 % y la inicial en el color pleno. */
export function emailAvatarStyle(email) {
    const color = emailAvatarColor(email);
    const r = parseInt(color.slice(1, 3), 16);
    const g = parseInt(color.slice(3, 5), 16);
    const b = parseInt(color.slice(5, 7), 16);
    return { backgroundColor: `rgba(${r}, ${g}, ${b}, 0.15)`, color };
}

/**
 * Completa lo digitado hasta un correo con formato VÁLIDO para la recomendación
 * de «crear nuevo» (nunca se recomienda un correo inválido).
 *   "nuevo"        => nuevo@gmail.com
 *   "nuevo@"       => nuevo@gmail.com
 *   "nuevo@gmail"  => nuevo@gmail.com
 *   "nuevo@gmail." => nuevo@gmail.com
 * Devuelve null si no hay completación lógica (p. ej. varios @).
 */
export function suggestEmail(text) {
    const t = String(text ?? '').trim().toLowerCase().replace(/\s+/g, '');
    if (t === '') return null;

    const isValid = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
    if (isValid(t)) return t;

    const parts = t.split('@');
    if (parts.length > 2) return null; // más de un @: sin recomendación lógica

    const [local, domain = ''] = parts;
    if (!local) return null; // empieza por @

    if (!t.includes('@')) return `${local}@gmail.com`;
    if (domain === '') return `${t}gmail.com`;
    if (!domain.includes('.')) {
        const completed = `${t}.com`;
        return isValid(completed) ? completed : null;
    }
    if (domain.endsWith('.')) {
        const completed = `${t}com`;
        return isValid(completed) ? completed : null;
    }

    return null;
}
