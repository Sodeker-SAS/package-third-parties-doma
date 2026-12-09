/**
 * Guardado de la Configuración Avanzada del perfil tributario: va por su propia
 * ruta, protegida con la acción `advancedTaxProfile`. La página la llama después
 * de guardar el tercero cuando el bloque cambió (`taxProfile.includesAdvanced`).
 */
import { useFetchPetition } from '../composables/useFetchPetition.js';
import { taxProfilePayload } from './thirdPartyTaxProfile.js';

/**
 * @param {string} url ruta de la app, p. ej. `/third-parties/15/tax-profile/advanced`
 * @param {object} form formulario del tercero (raíz con persona, IVA y legislación, y `taxProfile`)
 * @returns {Promise<{ ok: boolean, message: string|null }>}
 */
export async function saveAdvancedTaxProfile(url, form) {
    if (!form?.taxProfile?.includesAdvanced) return { ok: true, message: null };
    const { fetchPetition } = useFetchPetition();
    const response = await fetchPetition(url, {
        method: 'PUT',
        body: {
            taxpayerTypeId: form.taxpayerTypeId || null,
            vatResponsibility: form.vatResponsibility || null,
            legislationTypeId: form.legislationTypeId || null,
            taxProfile: taxProfilePayload(form.taxProfile),
        },
    });
    if (response.ok) {
        form.taxProfile.includesAdvanced = false;
        return { ok: true, message: null };
    }
    const data = response.data ?? {};
    return { ok: false, message: data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'No se guardó la Configuración Avanzada.') };
}
