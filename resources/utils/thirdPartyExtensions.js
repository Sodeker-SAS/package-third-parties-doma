/**
 * Registro de los formularios de extensión que pinta el paquete: código del
 * formulario en el catálogo (p. ej. `employees`) → sus secciones, el componente
 * del formulario, el de la ficha y su estado. El formulario de terceros abre una
 * pestaña por cada formulario de extensión que pidan los tipos elegidos y que
 * aplique a la empresa; si el paquete no tiene su componente, la pestaña muestra
 * «Sin datos adicionales.».
 *
 * Lo llena el paquete al cargar sus extensiones: una app no registra nada.
 * Los datos de cada extensión viven en `form.extensions[<código>]`.
 */
const registry = new Map();

/**
 * @param {string} formCode código del formulario en el catálogo
 * @param {{
 *   sections: Array<{ key: string, label: string, description?: string, icon?: string, fields?: string[] }>,
 *   component: object,
 *   detailComponent?: object,
 *   createState?: (initial?: object) => object,
 *   validate?: (state: object, requirements: object) => Record<string, true>,
 *   payload?: (state: object) => object,
 * }} definition
 */
export function registerThirdPartyExtension(formCode, definition) {
    registry.set(formCode, definition);
}

/** La extensión registrada para un formulario, o null. */
export function thirdPartyExtension(formCode) {
    return registry.get(formCode) ?? null;
}

/** Deja en `form.extensions` el estado de cada extensión activa que no lo tenga. */
export function ensureThirdPartyExtensionStates(form, formCodes = [], initialStates = {}) {
    if (!form || typeof form !== 'object') return;
    if (!form.extensions || typeof form.extensions !== 'object') form.extensions = {};
    formCodes.forEach((code) => {
        const extension = thirdPartyExtension(code);
        if (!extension?.createState || form.extensions[code]) return;
        form.extensions[code] = extension.createState(initialStates[code] ?? null);
    });
}

/** Errores de las extensiones activas: `{ '<código>.<campo>': true }`. */
export function collectThirdPartyExtensionErrors(form, formCodes = [], requirements = {}) {
    return formCodes.reduce((errors, code) => {
        const extension = thirdPartyExtension(code);
        if (!extension?.validate) return errors;
        return { ...errors, ...extension.validate(form?.extensions?.[code], requirements) };
    }, {});
}

/** Bloque `extensions` para enviar: solo las activas, limpias. */
export function thirdPartyExtensionsPayload(form, formCodes = []) {
    return formCodes.reduce((payload, code) => {
        const state = form?.extensions?.[code];
        if (!state) return payload;
        const extension = thirdPartyExtension(code);
        payload[code] = extension?.payload ? extension.payload(state) : state;
        return payload;
    }, {});
}
