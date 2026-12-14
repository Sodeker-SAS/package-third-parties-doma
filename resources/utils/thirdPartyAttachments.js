/**
 * Adjuntos del tercero base (DOMA-183): foto, firma y documentos en una sola
 * lista del backend (`shd_third_party_attachments`), separada aquí en el estado
 * que usan el formulario y la ficha:
 *
 *     { avatar, signature, documents: [], removed: [] }
 *
 * Cada documento puede llevar la clasificación del catálogo de un formulario que
 * aplica al tercero (formulario → categoría → tipo) y su vigencia. Los nuevos
 * quedan `pending` hasta que la página guarda el tercero y llama
 * `syncThirdPartyAttachments`.
 */
import { useFetchPetition } from '../composables/useFetchPetition.js';
import { selectedTypesHaveForm } from './thirdPartyTypeRequirements.js';

export const ATTACHMENT_KINDS = Object.freeze({
    document: 'document',
    avatar: 'avatar',
    signature: 'signature',
});

/** Días antes del vencimiento en que un documento se marca «Por vencer». */
export const EXPIRING_SOON_DAYS = 30;

/** Formatos que se muestran en miniatura. */
const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

let pendingSequence = 0;

/** Estado vacío, o el de un tercero con la lista que entrega el backend. */
export function createThirdPartyAttachmentsState(list = []) {
    const items = Array.isArray(list) ? list : [];
    const lastOfKind = (kind) => items.filter((item) => item.kind === kind).at(-1) ?? null;

    return {
        avatar: lastOfKind(ATTACHMENT_KINDS.avatar),
        signature: lastOfKind(ATTACHMENT_KINDS.signature),
        documents: items.filter((item) => (item.kind ?? ATTACHMENT_KINDS.document) === ATTACHMENT_KINDS.document),
        removed: [],
    };
}

/** El adjunto es una imagen (por su extensión). */
export function isImageAttachment(document) {
    return IMAGE_EXTENSIONS.includes(String(document?.extension ?? '').toLowerCase());
}

/**
 * Adjunto nuevo, todavía sin subir. `uid` lo identifica mientras no tenga `uuid`
 * del backend; `preview` es la miniatura local de una imagen.
 */
export function createPendingAttachment(file, kind = ATTACHMENT_KINDS.document, meta = {}) {
    pendingSequence += 1;
    const extension = String(file?.name ?? '').includes('.') ? String(file.name).split('.').pop().toLowerCase() : '';
    const uid = `pending-${Date.now()}-${pendingSequence}`;
    const image = IMAGE_EXTENSIONS.includes(extension);
    return {
        uid,
        uuid: uid,
        kind,
        name: file?.name ?? '',
        size: Math.round(((file?.size ?? 0) / 1048576) * 100) / 100,
        extension,
        url: kind === ATTACHMENT_KINDS.document ? null : URL.createObjectURL(file),
        preview: kind === ATTACHMENT_KINDS.document && image && file ? URL.createObjectURL(file) : null,
        formCode: meta.formCode ?? null,
        categoryCode: meta.categoryCode ?? null,
        typeCode: meta.typeCode ?? null,
        description: meta.description ?? null,
        issuedAt: meta.issuedAt ?? null,
        expiresAt: meta.expiresAt ?? null,
        isPrivate: !!meta.isPrivate,
        pending: true,
        file,
    };
}

/**
 * Formularios con catálogo de documentos que aplican al tercero: los `core`
 * (siempre) y los que piden sus tipos.
 */
export function attachmentFormsFor(selectedTypeIds, thirdPartyTypes = [], thirdPartyForms = []) {
    return thirdPartyForms
        .filter((form) => (form.documentCategories ?? []).length)
        .filter((form) => form.kind === 'core' || selectedTypesHaveForm(selectedTypeIds, thirdPartyTypes, form.code))
        .map((form) => ({ code: form.code, name: form.name, categories: form.documentCategories }));
}

/**
 * Categorías de los formularios que aplican, para el selector «Categoría»: con más
 * de un formulario se antepone su nombre. `id` = `formulario|categoría`.
 */
export function documentCategoryOptions(forms = []) {
    return forms.flatMap((form) => form.categories.map((category) => ({
        id: `${form.code}|${category.code}`,
        description: forms.length > 1 ? `${form.name} · ${category.name}` : category.name,
        formCode: form.code,
        categoryCode: category.code,
        types: category.types,
    })));
}

/**
 * Opciones de «Tipo Documento» para un solo selector agrupado por categoría (con más
 * de un formulario, `formulario · categoría`). `id` = `formulario|categoría|tipo`.
 */
export function documentTypeOptions(forms = []) {
    return forms.flatMap((form) => form.categories.flatMap((category) => category.types.map((type) => ({
        id: `${form.code}|${category.code}|${type.code}`,
        description: type.name,
        group: forms.length > 1 ? `${form.name} · ${category.name}` : category.name,
        formCode: form.code,
        categoryCode: category.code,
        typeCode: type.code,
        hasExpiration: !!type.hasExpiration,
    }))));
}

/** Nombres de la clasificación de un documento, o null si no la tiene o ya no aplica. */
export function documentClassification(document, forms = []) {
    if (!document?.typeCode) return null;
    const form = forms.find((item) => item.code === document.formCode);
    const category = form?.categories.find((item) => item.code === document.categoryCode);
    const type = category?.types.find((item) => item.code === document.typeCode);
    return {
        form: form?.name ?? document.formCode,
        category: category?.name ?? document.categoryCode,
        type: type?.name ?? document.typeCode,
        hasExpiration: !!type?.hasExpiration,
    };
}

/**
 * Lo que impide subir los documentos nuevos, como mensaje, o null: un tipo que vence
 * sin fecha de vencimiento, o un vencimiento anterior a la expedición. La página lo
 * revisa antes de guardar el tercero, porque los adjuntos se suben después.
 */
export function pendingAttachmentsIssue(state, forms = []) {
    for (const document of state?.documents ?? []) {
        if (!document.pending || !document.typeCode) continue;
        if (documentClassification(document, forms)?.hasExpiration && !document.expiresAt) {
            return `Indique la fecha de vencimiento de ${document.name}.`;
        }
        if (document.issuedAt && document.expiresAt && document.expiresAt < document.issuedAt) {
            return `La fecha de vencimiento de ${document.name} es anterior a la de expedición.`;
        }
    }
    return null;
}

/** Clave de la categoría de un documento clasificado (`formulario|categoría`), o null. */
export function documentCategoryKey(document) {
    return document?.typeCode ? `${document.formCode}|${document.categoryCode}` : null;
}

/**
 * Grupos de documentos por categoría, en el orden del catálogo: primero los que
 * faltan por clasificar y al final los que ya no están en el catálogo.
 *
 * @returns {{ key: string, label: string, documents: object[] }[]}
 */
export function groupDocumentsByCategory(documents = [], forms = []) {
    const groups = new Map();
    const add = (key, label, document) => {
        if (!groups.has(key)) groups.set(key, { key, label, documents: [] });
        groups.get(key).documents.push(document);
    };

    const unclassified = documents.filter((document) => !document.typeCode);
    if (unclassified.length) groups.set('unclassified', { key: 'unclassified', label: 'Sin clasificar', documents: unclassified });

    documentCategoryOptions(forms).forEach((category) => {
        const items = documents.filter((document) => documentCategoryKey(document) === category.id);
        if (items.length) groups.set(category.id, { key: category.id, label: category.description, documents: items });
    });

    documents
        .filter((document) => document.typeCode && !groups.has(documentCategoryKey(document)))
        .forEach((document) => add(documentCategoryKey(document), documentClassification(document, forms)?.category ?? 'Otros', document));

    return Array.from(groups.values());
}

/**
 * Filtros de la sección de adjuntos: Todos, cada categoría con documentos y, si los
 * hay, Vencidos y Por vencer. Cada uno con su número.
 *
 * @returns {{ key: string, label: string, count: number, tone?: string }[]}
 */
export function documentFilters(documents = [], forms = [], today = new Date()) {
    const expired = documents.filter((document) => documentExpiryState(document, today) === 'expired').length;
    const expiring = documents.filter((document) => documentExpiryState(document, today) === 'expiring').length;

    return [
        { key: 'all', label: 'Todos', count: documents.length },
        ...groupDocumentsByCategory(documents, forms).map((group) => ({
            key: group.key,
            label: group.label,
            count: group.documents.length,
            ...(group.key === 'unclassified' ? { tone: 'warning' } : {}),
        })),
        ...(expired ? [{ key: 'expired', label: 'Vencidos', count: expired, tone: 'danger' }] : []),
        ...(expiring ? [{ key: 'expiring', label: 'Por vencer', count: expiring, tone: 'warning' }] : []),
    ];
}

/** Documentos de un filtro de `documentFilters`. */
export function filterDocuments(documents = [], key = 'all', today = new Date()) {
    if (key === 'all') return documents;
    if (key === 'expired' || key === 'expiring') return documents.filter((document) => documentExpiryState(document, today) === key);
    if (key === 'unclassified') return documents.filter((document) => !document.typeCode);
    return documents.filter((document) => documentCategoryKey(document) === key);
}

/** `expired`, `expiring` o null según la fecha de vencimiento. */
export function documentExpiryState(document, today = new Date()) {
    if (!document?.expiresAt) return null;
    const expires = new Date(`${String(document.expiresAt).slice(0, 10)}T23:59:59`);
    if (Number.isNaN(expires.getTime())) return null;
    if (expires < today) return 'expired';
    const days = (expires - today) / 86400000;
    return days <= EXPIRING_SOON_DAYS ? 'expiring' : null;
}

/** Hay algo por subir o por borrar. */
export function hasPendingAttachmentChanges(state) {
    if (!state) return false;
    return !!(state.avatar?.pending || state.signature?.pending
        || state.documents.some((item) => item.pending) || state.removed.length);
}

/**
 * Sube lo pendiente y borra lo quitado, después de guardar el tercero.
 * `url` es la base de los adjuntos del tercero en la app, p. ej.
 * `/third-parties/15/attachments`. Devuelve los nombres que fallaron.
 *
 * @returns {Promise<{ failed: string[], state: object }>}
 */
export async function syncThirdPartyAttachments(state, url) {
    const { fetchPetition, uploadFile } = useFetchPetition();
    const failed = [];
    const next = { ...state, documents: [...state.documents], removed: [] };

    for (const uuid of state.removed) {
        const response = await fetchPetition(`${url}/${uuid}`, { method: 'DELETE' });
        if (!response.ok) failed.push(uuid);
    }

    const upload = async (item) => {
        const body = new FormData();
        body.append('file', item.file);
        body.append('kind', item.kind);
        if (item.typeCode) {
            body.append('form_code', item.formCode);
            body.append('category_code', item.categoryCode);
            body.append('type_code', item.typeCode);
        }
        if (item.description) body.append('description', item.description);
        if (item.issuedAt) body.append('issued_at', item.issuedAt);
        if (item.expiresAt) body.append('expires_at', item.expiresAt);
        body.append('is_private', item.isPrivate ? '1' : '0');

        const response = await uploadFile(url, body);
        if (response.ok && response.data?.data) return response.data.data;
        failed.push(item.name);
        return null;
    };

    for (const kind of [ATTACHMENT_KINDS.avatar, ATTACHMENT_KINDS.signature]) {
        if (state[kind]?.pending) next[kind] = (await upload(state[kind])) ?? state[kind];
    }

    for (const [index, item] of state.documents.entries()) {
        if (!item.pending) continue;
        const saved = await upload(item);
        if (!saved) continue;
        if (item.preview) URL.revokeObjectURL(item.preview);
        next.documents[index] = saved;
    }

    return { failed, state: next };
}
