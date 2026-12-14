<script>
    import { Tooltip } from 'bootstrap';
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import {
        createPendingAttachment,
        documentClassification,
        documentExpiryState,
        documentFilters,
        documentTypeOptions,
        filterDocuments,
        isImageAttachment,
    } from '../../utils/thirdPartyAttachments.js';

    /** Fecha `AAAA-MM-DD` como «05 mar 2026». */
    const formatDate = (value) => {
        if (!value) return '';
        const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    /** Tooltip de Bootstrap (`v-tooltip="texto"`); si el texto cambia, se actualiza. */
    const tooltip = {
        mounted(el, { value }) {
            Tooltip.getOrCreateInstance(el, { title: value, trigger: 'hover focus' });
        },
        updated(el, { value, oldValue }) {
            if (value !== oldValue) Tooltip.getInstance(el)?.setContent({ '.tooltip-inner': value });
        },
        beforeUnmount(el) {
            Tooltip.getInstance(el)?.dispose();
        },
    };

    /** Desde cuántos documentos se muestran los filtros. */
    const FILTERS_FROM = 5;

    const keyOf = (document) => document.uid ?? document.uuid;

    const typeKeyOf = (document) => (document.typeCode ? `${document.formCode}|${document.categoryCode}|${document.typeCode}` : '');

    /**
     * Documentos del tercero: la zona de carga y una fila por archivo con el nombre,
     * la clasificación (un selector agrupado por categoría, del catálogo de los
     * formularios que aplican), el detalle y las acciones (privado, ver y quitar).
     * Si la clasificación vence, la fila pide sus fechas. Desde cinco documentos, la
     * lista se filtra (Todos, Sin clasificar, cada categoría, Vencidos y Por vencer).
     *
     * Los nuevos se suben al guardar el tercero; los guardados se ven y se quitan, y
     * su clasificación ya no cambia. Con `readonly` solo se ven (la ficha).
     */
    export default {
        name: 'AttachmentsSection',
        components: { Select2, DateField },
        directives: { tooltip },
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
            /** Segunda línea de la zona de carga: formatos y peso que acepta la app. */
            hint: { type: String, default: 'PDF, JPG, PNG, Word, Excel o PowerPoint · máximo 10 MB por archivo' },
        },
        data() {
            return {
                dragging: false,
                filter: 'all',
            };
        },
        computed: {
            state() {
                return this.modelValue;
            },
            types() {
                return documentTypeOptions(this.forms);
            },
            documents() {
                return this.state.documents.map((document) => {
                    const typeKey = typeKeyOf(document);
                    return {
                        ...document,
                        key: keyOf(document),
                        typeKey,
                        type: this.types.find((type) => type.id === typeKey) ?? null,
                        classification: documentClassification(document, this.forms),
                        expiry: documentExpiryState(document),
                    };
                });
            },
            hasCatalog() {
                return this.types.length > 0;
            },
            filters() {
                return documentFilters(this.documents, this.forms);
            },
            /** Los filtros ayudan a navegar una lista larga; con pocos documentos sobran. */
            showFilters() {
                return this.documents.length >= FILTERS_FROM && this.filters.length > 2;
            },
            visibleDocuments() {
                return filterDocuments(this.documents, this.showFilters ? this.filter : 'all');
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
            patchDocument(key, values) {
                this.update({ documents: this.state.documents.map((document) => (keyOf(document) === key ? { ...document, ...values } : document)) });
            },
            pick() {
                if (this.editable) this.$refs.input?.click();
            },
            addFiles(fileList) {
                const files = Array.from(fileList ?? []);
                if (!files.length || !this.editable) return;
                this.filter = 'all';
                this.update({ documents: [...this.state.documents, ...files.map((file) => createPendingAttachment(file))] });
            },
            onFileChange(event) {
                this.addFiles(event.target.files);
                event.target.value = '';
            },
            onDrop(event) {
                this.dragging = false;
                this.addFiles(event.dataTransfer?.files);
            },
            /** Tipo elegido en la fila: guarda la clasificación; sin vencimiento, sin fechas. */
            setType(document, typeKey) {
                const type = this.types.find((option) => option.id === typeKey) ?? null;
                this.patchDocument(document.key, {
                    formCode: type?.formCode ?? null,
                    categoryCode: type?.categoryCode ?? null,
                    typeCode: type?.typeCode ?? null,
                    ...(type?.hasExpiration ? {} : { issuedAt: null, expiresAt: null }),
                });
            },
            /** Las fechas se piden al subir un documento cuya clasificación vence. */
            showsDates(document) {
                return document.pending && this.editable && !!document.type?.hasExpiration;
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
        <!-- Zona de carga -->
        <div
            v-if="!readonly"
            class="attachments-section__drop d-flex flex-column align-items-center justify-content-center text-center border border-dashed border-primary rounded px-3 py-3 mb-3"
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
            <i class="ri-upload-cloud-2-line fs-24 text-primary lh-1 mb-2"></i>
            <p class="fs-13 text-primary mb-1">Arrastre los archivos aquí o haga clic para seleccionarlos</p>
            <p v-if="hint" class="fs-12 text-muted mb-0">{{ hint }}</p>
            <input ref="input" type="file" class="d-none" multiple @change="onFileChange">
        </div>

        <!-- Filtros, cuando la lista es larga -->
        <div v-if="showFilters" class="d-flex flex-wrap gap-1 mb-3" role="tablist" aria-label="Filtrar documentos">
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

        <div v-if="visibleDocuments.length">
            <div
                v-for="document in visibleDocuments"
                :key="document.key"
                class="attachments-section__row border-bottom py-2"
                :class="{ 'attachments-section__row--catalog': hasCatalog }"
            >
                <!-- Archivo: el nombre conserva siempre su espacio -->
                <div class="attachments-section__file d-flex align-items-center gap-3">
                    <img v-if="thumbnail(document)" :src="thumbnail(document)" alt="" class="attachments-section__thumb rounded border flex-shrink-0">
                    <div v-else class="avatar-xs flex-shrink-0">
                        <div class="avatar-title bg-light rounded fs-16"><i :class="icon(document.extension)"></i></div>
                    </div>
                    <div class="attachments-section__name">
                        <p class="fs-13 fw-medium mb-0 text-truncate" :title="document.name">{{ document.name }}</p>
                        <p class="text-muted fs-12 mb-0 text-truncate">
                            {{ sizeLabel(document.size) }} · {{ document.pending ? 'Por subir' : 'Guardado' }}
                            <span v-if="document.expiresAt" :class="{ 'text-danger': document.expiry === 'expired', 'text-warning': document.expiry === 'expiring' }">
                                · {{ document.expiry === 'expired' ? 'Vencido' : 'Vence' }} {{ formatDate(document.expiresAt) }}
                            </span>
                            <i v-if="document.isPrivate" class="ri-lock-line ms-1" title="Privado"></i>
                        </p>
                    </div>
                </div>

                <!-- Clasificación -->
                <div v-if="hasCatalog" class="attachments-section__type">
                    <Select2
                        v-if="document.pending && editable"
                        :model-value="document.typeKey"
                        :options="types"
                        value-field="id"
                        text-field="description"
                        group-field="group"
                        placeholder="Seleccione Clasificación"
                        @update:model-value="setType(document, $event)"
                    />
                    <input
                        v-else
                        type="text"
                        class="form-control bg-light"
                        readonly
                        :value="document.classification ? document.classification.type : 'Sin clasificar'"
                        :title="document.classification ? `${document.classification.category} · ${document.classification.type}` : ''"
                        aria-label="Clasificación"
                    >
                </div>

                <!-- Detalle -->
                <div class="attachments-section__detail">
                    <input
                        v-if="document.pending && editable"
                        :value="document.description ?? ''"
                        type="text"
                        maxlength="255"
                        class="form-control"
                        placeholder="Ingrese detalles o referencias"
                        aria-label="Detalle"
                        @input="patchDocument(document.key, { description: $event.target.value || null })"
                    >
                    <input v-else type="text" class="form-control bg-light" readonly :value="document.description ?? ''" placeholder="Sin detalle" aria-label="Detalle">
                </div>

                <!-- Acciones: privado, ver y quitar -->
                <div class="attachments-section__actions d-flex align-items-center gap-1">
                    <button
                        v-if="document.pending && editable"
                        type="button"
                        class="btn btn-icon btn-sm attachments-section__action"
                        :class="{ 'attachments-section__action--on': document.isPrivate }"
                        v-tooltip="'Privado: requiere permisos para ver documentos privados'"
                        :aria-pressed="document.isPrivate"
                        :aria-label="document.isPrivate ? 'Quitar privado' : 'Marcar como privado'"
                        @click="patchDocument(document.key, { isPrivate: !document.isPrivate })"
                    >
                        <i class="fs-16" :class="document.isPrivate ? 'ri-lock-fill' : 'ri-lock-unlock-line'"></i>
                    </button>
                    <a v-if="document.url && !document.pending" :href="document.url" target="_blank" rel="noopener" class="btn btn-icon btn-sm attachments-section__action" title="Ver documento" aria-label="Ver documento">
                        <i class="ri-eye-line fs-16"></i>
                    </a>
                    <button v-if="!readonly && (document.pending || !protectSaved)" type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar documento" aria-label="Quitar documento" @click="remove(document)">
                        <i class="ri-delete-bin-5-line fs-16"></i>
                    </button>
                </div>

                <!-- Vigencia, si la clasificación vence: debajo de la clasificación y del detalle -->
                <div v-if="showsDates(document)" class="attachments-section__dates">
                    <div>
                        <label class="form-label fs-12 mb-1">Fecha Expedición</label>
                        <DateField :model-value="document.issuedAt ?? ''" @update:model-value="patchDocument(document.key, { issuedAt: $event || null })" />
                    </div>
                    <div>
                        <label class="form-label fs-12 mb-1">Fecha Vencimiento<span class="text-danger ms-1">*</span></label>
                        <DateField
                            :model-value="document.expiresAt ?? ''"
                            :min="document.issuedAt || null"
                            :invalid="!document.expiresAt"
                            @update:model-value="patchDocument(document.key, { expiresAt: $event || null })"
                        />
                    </div>
                </div>
            </div>
        </div>
        <div v-else-if="readonly" class="text-center text-muted py-3">
            <i class="ri-file-list-3-line fs-36 d-block mb-1"></i>Sin documentos.
        </div>
    </div>
</template>

<style scoped>
.attachments-section__drop {
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease;
}

.attachments-section__drop:hover {
    background-color: var(--vz-primary-bg-subtle);
}

.attachments-section__row {
    display: grid;
    grid-template-columns: minmax(12rem, 1.2fr) minmax(10rem, 1fr) auto;
    gap: 0.5rem 1rem;
    align-items: center;
}

.attachments-section__row--catalog {
    grid-template-columns: minmax(12rem, 1.2fr) minmax(11rem, 1fr) minmax(11rem, 1fr) auto;
}

.attachments-section__file,
.attachments-section__name {
    min-width: 0;
}

.attachments-section__dates {
    grid-column: 2 / -2;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem 1rem;
}

/* Ver y privado en gris en todas las apps; quitar va en rojo (btn-ghost-danger). */
.attachments-section__action {
    color: var(--vz-secondary-color);
}

.attachments-section__action:hover,
.attachments-section__action--on {
    color: var(--vz-body-color);
    background-color: var(--vz-light);
}

@media (max-width: 767.98px) {
    .attachments-section__row,
    .attachments-section__row--catalog {
        grid-template-columns: minmax(0, 1fr) auto;
    }

    .attachments-section__file {
        grid-row: 1;
        grid-column: 1;
    }

    .attachments-section__actions {
        grid-row: 1;
        grid-column: 2;
    }

    .attachments-section__type,
    .attachments-section__detail,
    .attachments-section__dates {
        grid-column: 1 / -1;
    }
}

.attachments-section__thumb {
    width: 2rem;
    height: 2rem;
    object-fit: cover;
}
</style>
