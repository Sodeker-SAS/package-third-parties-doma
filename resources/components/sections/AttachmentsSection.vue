<script>
    import AttachmentClassifyModal from './AttachmentClassifyModal.vue';
    import {
        createPendingAttachment,
        documentClassification,
        documentExpiryState,
    } from '../../utils/thirdPartyAttachments.js';

    /** Fecha `AAAA-MM-DD` como «05 mar 2026». */
    const formatDate = (value) => {
        if (!value) return '';
        const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    /**
     * Documentos del tercero. Se cargan en la zona de DOMA y cada uno se clasifica
     * en un modal con el catálogo de los formularios que le aplican (categoría →
     * tipo) y, si el tipo vence, sus fechas. Los nuevos se suben al guardar el
     * tercero; los guardados se pueden ver y quitar.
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
        },
        data() {
            return {
                dragging: false,
                /** Uids de los documentos por clasificar, en orden. */
                queue: [],
                queueTotal: 0,
                editingUid: null,
            };
        },
        computed: {
            state() {
                return this.modelValue;
            },
            documents() {
                return this.state.documents.map((document) => ({
                    ...document,
                    key: document.uid ?? document.uuid,
                    classification: documentClassification(document, this.forms),
                    expiry: documentExpiryState(document),
                }));
            },
            editing() {
                return this.state.documents.find((document) => (document.uid ?? document.uuid) === this.editingUid) ?? null;
            },
            queuePosition() {
                return this.queueTotal - this.queue.length + 1;
            },
            hasCatalog() {
                return this.forms.some((form) => (form.categories ?? []).length);
            },
        },
        methods: {
            update(patch) {
                this.$emit('update:modelValue', { ...this.state, ...patch });
            },
            pick() {
                if (!this.disabled) this.$refs.input?.click();
            },
            addFiles(fileList) {
                const files = Array.from(fileList ?? []);
                if (!files.length || this.disabled) return;
                const added = files.map((file) => ({ ...createPendingAttachment(file), uid: `doc-${Date.now()}-${Math.random().toString(36).slice(2, 8)}` }));
                this.update({ documents: [...this.state.documents, ...added] });
                if (this.hasCatalog) {
                    this.queue = added.map((document) => document.uid);
                    this.queueTotal = this.queue.length;
                    this.editingUid = this.queue.shift();
                }
            },
            onFileChange(event) {
                this.addFiles(event.target.files);
                event.target.value = '';
            },
            onDrop(event) {
                this.dragging = false;
                this.addFiles(event.dataTransfer?.files);
            },
            classify(document) {
                this.queue = [];
                this.queueTotal = 1;
                this.editingUid = document.uid ?? document.uuid;
            },
            next() {
                this.editingUid = this.queue.length ? this.queue.shift() : null;
            },
            saveClassification(values) {
                const documents = this.state.documents.map((document) => ((document.uid ?? document.uuid) === this.editingUid ? { ...document, ...values } : document));
                this.update({ documents });
                this.next();
            },
            closeModal() {
                this.queue = [];
                this.editingUid = null;
            },
            remove(document) {
                if (this.protectSaved && !document.pending) return;
                const documents = this.state.documents.filter((item) => (item.uid ?? item.uuid) !== document.key);
                const removed = document.pending ? this.state.removed : [...this.state.removed, document.uuid];
                this.update({ documents, removed });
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
            formatDate,
        },
    };
</script>

<template>
    <div>
        <div class="d-flex align-items-center mb-3">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-0 flex-grow-1">
                Documentos<span v-if="documents.length" class="badge bg-light text-muted ms-2">{{ documents.length }}</span>
            </h6>
            <button type="button" class="btn btn-soft-primary btn-sm" :disabled="disabled" @click="pick">
                <i class="ri-upload-2-line align-bottom me-1"></i>Subir Documentos
            </button>
        </div>

        <!-- Zona de carga (la misma de DOMA) -->
        <div
            class="attachments-section__drop position-relative d-flex align-items-center justify-content-center border border-dashed border-primary rounded mb-3"
            :class="{ 'bg-primary-subtle': dragging, 'opacity-50': disabled }"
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

        <div v-if="documents.length" class="vstack gap-2">
            <div v-for="document in documents" :key="document.key" class="border rounded p-3 d-flex align-items-center gap-3">
                <div class="avatar-sm flex-shrink-0">
                    <div class="avatar-title bg-light rounded fs-20"><i :class="icon(document.extension)"></i></div>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <p class="fw-medium mb-1 text-truncate">
                        <template v-if="document.classification">{{ document.classification.type }}</template>
                        <template v-else>{{ document.name }}</template>
                    </p>
                    <p class="text-muted fs-12 mb-0 text-truncate">
                        <template v-if="document.classification">{{ document.classification.category }} · </template>
                        <template v-if="document.classification || document.description">{{ document.description || document.name }} · </template>
                        {{ sizeLabel(document.size) }}
                        <template v-if="document.expiresAt"> · Vence {{ formatDate(document.expiresAt) }}</template>
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-end gap-1">
                    <span v-if="document.pending" class="badge bg-info-subtle text-info">Por subir</span>
                    <span v-if="!document.classification && hasCatalog" class="badge bg-warning-subtle text-warning">Sin clasificar</span>
                    <span v-if="document.expiry === 'expired'" class="badge bg-danger-subtle text-danger">Vencido</span>
                    <span v-else-if="document.expiry === 'expiring'" class="badge bg-warning-subtle text-warning">Por vencer</span>
                    <span v-if="document.isPrivate" class="badge bg-light text-muted"><i class="ri-lock-line align-bottom"></i> Privado</span>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <a v-if="document.url && !document.pending" :href="document.url" target="_blank" rel="noopener" class="btn btn-ghost-primary btn-icon btn-sm" title="Ver documento" aria-label="Ver documento">
                        <i class="ri-eye-line fs-16"></i>
                    </a>
                    <button v-if="document.pending && hasCatalog" type="button" class="btn btn-ghost-primary btn-icon btn-sm" :disabled="disabled" title="Clasificar" aria-label="Clasificar" @click="classify(document)">
                        <i class="ri-price-tag-3-line fs-16"></i>
                    </button>
                    <button v-if="document.pending || !protectSaved" type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar documento" aria-label="Quitar documento" @click="remove(document)">
                        <i class="ri-delete-bin-5-line fs-16"></i>
                    </button>
                </div>
            </div>
        </div>
        <div v-else class="text-center text-muted py-3">
            <i class="ri-file-list-3-line fs-36 d-block mb-1"></i>Sin documentos.
        </div>

        <AttachmentClassifyModal
            :document="editing"
            :forms="forms"
            :position="queuePosition"
            :total="queueTotal"
            @save="saveClassification"
            @skip="next"
            @close="closeModal"
        />
    </div>
</template>

<style scoped>
.attachments-section__drop {
    min-height: 4.5rem;
    cursor: pointer;
    transition: background-color 0.15s ease;
}
</style>
