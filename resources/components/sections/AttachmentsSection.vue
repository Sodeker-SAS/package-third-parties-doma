<script>
    import AttachmentClassifyModal from './AttachmentClassifyModal.vue';
    import {
        createPendingAttachment,
        documentClassification,
        documentExpiryState,
        documentFilters,
        filterDocuments,
        groupDocumentsByCategory,
        isImageAttachment,
    } from '../../utils/thirdPartyAttachments.js';

    /** Fecha `AAAA-MM-DD` como «05 mar 2026». */
    const formatDate = (value) => {
        if (!value) return '';
        const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    const keyOf = (document) => document.uid ?? document.uuid;

    /**
     * Documentos del tercero. Se cargan en la zona de DOMA y, si los formularios que
     * le aplican tienen catálogo, se clasifican todos juntos en un modal (una fila
     * por archivo). La lista se navega por categoría (Todos, Sin clasificar, cada
     * categoría, Vencidos y Por vencer). Los nuevos se suben al guardar el tercero;
     * los guardados se pueden ver y quitar. Con `readonly` solo se ven (la ficha).
     */
    export default {
        name: 'AttachmentsSection',
        components: { AttachmentClassifyModal },
        emits: ['update:modelValue'],
        props: {
            /** Estado de adjuntos: `{ avatar, signature, documents, removed }`. */
            modelValue: { type: Object, required: true },
            /** Formularios con catálogo de documentos que aplican al tercero. */
            forms: { type: Array, default: () => [] },
            disabled: { type: Boolean, default: false },
            /** Los documentos guardados no se quitan (sin el permiso de editar); los nuevos sí. */
            protectSaved: { type: Boolean, default: false },
            /** Solo ver: sin cargar, clasificar ni quitar. */
            readonly: { type: Boolean, default: false },
        },
        data() {
            return {
                dragging: false,
                filter: 'all',
                /** Documentos abiertos en el modal de clasificar. */
                classifying: [],
            };
        },
        computed: {
            state() {
                return this.modelValue;
            },
            documents() {
                return this.state.documents.map((document) => ({
                    ...document,
                    key: keyOf(document),
                    classification: documentClassification(document, this.forms),
                    expiry: documentExpiryState(document),
                }));
            },
            hasCatalog() {
                return this.forms.some((form) => (form.categories ?? []).length);
            },
            filters() {
                return documentFilters(this.documents, this.forms);
            },
            /** En Todos se agrupa por categoría; en un filtro, una sola lista. */
            groups() {
                if (this.filter === 'all') {
                    const groups = groupDocumentsByCategory(this.documents, this.forms);
                    return this.hasCatalog || groups.length > 1
                        ? groups
                        : [{ key: 'all', label: '', documents: this.documents }];
                }
                return [{ key: this.filter, label: '', documents: filterDocuments(this.documents, this.filter) }];
            },
            pendingUnclassified() {
                return this.state.documents.filter((document) => document.pending && !document.typeCode);
            },
            classifyingDocuments() {
                return this.classifying
                    .map((uid) => this.state.documents.find((document) => keyOf(document) === uid))
                    .filter(Boolean);
            },
            editable() {
                return !this.readonly && !this.disabled;
            },
        },
        watch: {
            filters(filters) {
                if (!filters.some((filter) => filter.key === this.filter)) this.filter = 'all';
            },
        },
        methods: {
            update(patch) {
                this.$emit('update:modelValue', { ...this.state, ...patch });
            },
            pick() {
                if (this.editable) this.$refs.input?.click();
            },
            addFiles(fileList) {
                const files = Array.from(fileList ?? []);
                if (!files.length || !this.editable) return;
                const added = files.map((file) => createPendingAttachment(file));
                this.update({ documents: [...this.state.documents, ...added] });
                if (this.hasCatalog) this.classifying = added.map(keyOf);
            },
            onFileChange(event) {
                this.addFiles(event.target.files);
                event.target.value = '';
            },
            onDrop(event) {
                this.dragging = false;
                this.addFiles(event.dataTransfer?.files);
            },
            classify(documents) {
                this.classifying = documents.map(keyOf);
            },
            saveClassification(rows) {
                const byUid = new Map(rows.map((row) => [row.uid, row.values]));
                this.update({ documents: this.state.documents.map((document) => (byUid.has(keyOf(document)) ? { ...document, ...byUid.get(keyOf(document)) } : document)) });
                this.classifying = [];
            },
            removeFromModal(uid) {
                const document = this.state.documents.find((item) => keyOf(item) === uid);
                this.classifying = this.classifying.filter((item) => item !== uid);
                if (document) this.remove({ ...document, key: uid });
            },
            remove(document) {
                if (this.readonly || (this.protectSaved && !document.pending)) return;
                if (document.preview) URL.revokeObjectURL(document.preview);
                const documents = this.state.documents.filter((item) => keyOf(item) !== document.key);
                const removed = document.pending ? this.state.removed : [...this.state.removed, document.uuid];
                this.update({ documents, removed });
            },
            thumbnail(document) {
                if (!isImageAttachment(document)) return null;
                return document.preview ?? (document.pending ? null : document.url ?? null);
            },
            sizeLabel(size) {
                const value = Number(size) || 0;
                return value >= 1 ? `${value.toFixed(2)} MB` : `${Math.max(1, Math.round(value * 1024))} KB`;
            },
            icon(extension) {
                const ext = String(extension || '').toLowerCase();
                if (ext === 'pdf') return 'ri-file-pdf-2-line text-danger';
                if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) return 'ri-image-2-line text-info';
                if (['xls', 'xlsx', 'csv'].includes(ext)) return 'ri-file-excel-2-line text-success';
                if (['doc', 'docx'].includes(ext)) return 'ri-file-word-2-line text-primary';
                return 'ri-file-text-line text-muted';
            },
            filterClass(filter) {
                if (filter.key === this.filter) return 'btn-primary';
                if (filter.tone === 'danger') return 'btn-soft-danger';
                if (filter.tone === 'warning') return 'btn-soft-warning';
                return 'btn-light';
            },
            formatDate,
        },
    };
</script>

<template>
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-0 flex-grow-1">
                Documentos<span v-if="documents.length" class="badge bg-light text-muted ms-2">{{ documents.length }}</span>
            </h6>
            <button v-if="editable && hasCatalog && pendingUnclassified.length" type="button" class="btn btn-soft-warning btn-sm" @click="classify(pendingUnclassified)">
                <i class="ri-price-tag-3-line align-bottom me-1"></i>Clasificar ({{ pendingUnclassified.length }})
            </button>
            <button v-if="!readonly" type="button" class="btn btn-soft-primary btn-sm" :disabled="disabled" @click="pick">
                <i class="ri-upload-2-line align-bottom me-1"></i>Subir Documentos
            </button>
        </div>

        <!-- Zona de carga (la misma de DOMA): amplia sin documentos, una franja con ellos -->
        <div
            v-if="!readonly"
            class="attachments-section__drop position-relative d-flex align-items-center justify-content-center border border-dashed border-primary rounded mb-3"
            :class="{ 'bg-primary-subtle': dragging, 'opacity-50': disabled, 'attachments-section__drop--empty': !documents.length }"
            role="button"
            tabindex="0"
            @click="pick"
            @keydown.enter.prevent="pick"
            @dragenter.prevent="dragging = true"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <p class="fs-12 text-center mb-0 text-primary">
                <i class="ri-folder-open-fill me-1"></i>Suelte los archivos aquí o haga clic para cargarlos.
            </p>
            <input ref="input" type="file" class="d-none" multiple @change="onFileChange">
        </div>

        <!-- Navegación por categoría -->
        <div v-if="filters.length > 2" class="d-flex flex-wrap gap-1 mb-3" role="tablist" aria-label="Filtrar documentos">
            <button
                v-for="item in filters"
                :key="item.key"
                type="button"
                role="tab"
                class="btn btn-sm rounded-pill"
                :class="filterClass(item)"
                :aria-selected="item.key === filter"
                @click="filter = item.key"
            >
                {{ item.label }}<span class="badge ms-1" :class="item.key === filter ? 'bg-white text-primary' : 'bg-body text-muted'">{{ item.count }}</span>
            </button>
        </div>

        <template v-if="documents.length">
            <template v-for="(group, index) in groups" :key="group.key">
                <h6 v-if="group.label" class="text-uppercase fs-11 fw-semibold mb-2" :class="[index ? 'mt-3' : '', group.key === 'unclassified' ? 'text-warning' : 'text-muted']">
                    {{ group.label }}<span class="fw-normal ms-1">({{ group.documents.length }})</span>
                </h6>
                <div class="list-group">
                    <div v-for="document in group.documents" :key="document.key" class="list-group-item d-flex align-items-center gap-3 py-2">
                        <img v-if="thumbnail(document)" :src="thumbnail(document)" alt="" class="attachments-section__thumb rounded border flex-shrink-0">
                        <div v-else class="avatar-xs flex-shrink-0">
                            <div class="avatar-title bg-light rounded fs-16"><i :class="icon(document.extension)"></i></div>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <p class="fw-medium mb-0 text-truncate">
                                {{ document.classification ? document.classification.type : document.name }}
                            </p>
                            <p class="text-muted fs-12 mb-0 text-truncate">
                                <template v-if="document.description">{{ document.description }} · </template>
                                <template v-if="document.classification">{{ document.name }} · </template>
                                {{ sizeLabel(document.size) }}
                                <template v-if="document.expiresAt"> · Vence {{ formatDate(document.expiresAt) }}</template>
                            </p>
                        </div>
                        <div class="d-none d-sm-flex flex-wrap align-items-center justify-content-end gap-1">
                            <span v-if="document.pending" class="badge bg-info-subtle text-info">Por subir</span>
                            <span v-if="document.expiry === 'expired'" class="badge bg-danger-subtle text-danger">Vencido</span>
                            <span v-else-if="document.expiry === 'expiring'" class="badge bg-warning-subtle text-warning">Por vencer</span>
                            <span v-if="document.isPrivate" class="badge bg-light text-muted"><i class="ri-lock-line align-bottom"></i> Privado</span>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <a v-if="document.url && !document.pending" :href="document.url" target="_blank" rel="noopener" class="btn btn-ghost-primary btn-icon btn-sm" title="Ver documento" aria-label="Ver documento">
                                <i class="ri-eye-line fs-16"></i>
                            </a>
                            <button v-if="editable && document.pending && hasCatalog" type="button" class="btn btn-ghost-primary btn-icon btn-sm" title="Clasificar" aria-label="Clasificar" @click="classify([document])">
                                <i class="ri-price-tag-3-line fs-16"></i>
                            </button>
                            <button v-if="!readonly && (document.pending || !protectSaved)" type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar documento" aria-label="Quitar documento" @click="remove(document)">
                                <i class="ri-delete-bin-5-line fs-16"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
            <p v-if="!groups.some((group) => group.documents.length)" class="text-center text-muted py-3 mb-0">Sin documentos.</p>
        </template>
        <div v-else class="text-center text-muted py-3">
            <i class="ri-file-list-3-line fs-36 d-block mb-1"></i>Sin documentos.
        </div>

        <AttachmentClassifyModal
            v-if="!readonly"
            :documents="classifyingDocuments"
            :forms="forms"
            @save="saveClassification"
            @remove="removeFromModal"
            @close="classifying = []"
        />
    </div>
</template>

<style scoped>
.attachments-section__drop {
    min-height: 2.75rem;
    cursor: pointer;
    transition: background-color 0.15s ease;
}

.attachments-section__drop--empty {
    min-height: 6rem;
}

.attachments-section__thumb {
    width: 2rem;
    height: 2rem;
    object-fit: cover;
}
</style>
