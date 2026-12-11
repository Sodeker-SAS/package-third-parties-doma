<script>
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import { documentTypeOptions, isImageAttachment } from '../../utils/thirdPartyAttachments.js';

    let sequence = 0;

    const rowFrom = (document) => ({
        uid: document.uid ?? document.uuid,
        typeKey: document.typeCode ? `${document.formCode}|${document.categoryCode}|${document.typeCode}` : '',
        description: document.description ?? '',
        issuedAt: document.issuedAt ?? '',
        expiresAt: document.expiresAt ?? '',
        isPrivate: !!document.isPrivate,
    });

    /**
     * Clasificar documentos del tercero en una sola vista: una fila por archivo con el
     * tipo (un selector agrupado por categoría, del catálogo de los formularios que
     * aplican), un detalle opcional, las fechas si el tipo vence y si es privado.
     * Guardar aplica todas las filas; «Clasificar después» cierra sin cambios.
     */
    export default {
        name: 'AttachmentClassifyModal',
        components: { Select2, DateField },
        emits: ['save', 'remove', 'close'],
        props: {
            /** Documentos a clasificar (pendientes de subir). Vacío = cerrado. */
            documents: { type: Array, default: () => [] },
            forms: { type: Array, default: () => [] },
        },
        data() {
            sequence += 1;
            return {
                modalId: `attachment-classify-modal-${sequence}`,
                rows: [],
                errors: {},
            };
        },
        computed: {
            open() {
                return this.documents.length > 0;
            },
            types() {
                return documentTypeOptions(this.forms);
            },
            items() {
                return this.rows
                    .map((row) => ({ row, document: this.documents.find((document) => (document.uid ?? document.uuid) === row.uid) }))
                    .filter((item) => item.document);
            },
        },
        watch: {
            documents: {
                immediate: true,
                handler(documents) {
                    const current = new Map(this.rows.map((row) => [row.uid, row]));
                    this.rows = documents.map((document) => current.get(document.uid ?? document.uuid) ?? rowFrom(document));
                    if (!documents.length) this.errors = {};
                },
            },
        },
        methods: {
            typeOf(row) {
                return this.types.find((type) => type.id === row.typeKey) ?? null;
            },
            clearError(uid, field) {
                if (this.errors[uid]?.[field]) this.errors = { ...this.errors, [uid]: { ...this.errors[uid], [field]: false } };
            },
            save() {
                const errors = {};
                this.rows.forEach((row) => {
                    const type = this.typeOf(row);
                    const rowErrors = {};
                    if (this.types.length && !type) rowErrors.type = true;
                    if (type?.hasExpiration && !row.expiresAt) rowErrors.expiresAt = true;
                    if (type?.hasExpiration && row.issuedAt && row.expiresAt && row.expiresAt < row.issuedAt) rowErrors.expiresAt = true;
                    if (Object.keys(rowErrors).length) errors[row.uid] = rowErrors;
                });
                this.errors = errors;
                if (Object.keys(errors).length) return;

                this.$emit('save', this.rows.map((row) => {
                    const type = this.typeOf(row);
                    return {
                        uid: row.uid,
                        values: {
                            formCode: type?.formCode ?? null,
                            categoryCode: type?.categoryCode ?? null,
                            typeCode: type?.typeCode ?? null,
                            description: row.description.trim() || null,
                            issuedAt: type?.hasExpiration ? (row.issuedAt || null) : null,
                            expiresAt: type?.hasExpiration ? (row.expiresAt || null) : null,
                            isPrivate: row.isPrivate,
                        },
                    };
                }));
            },
            sizeLabel(size) {
                const value = Number(size) || 0;
                return value >= 1 ? `${value.toFixed(2)} MB` : `${Math.max(1, Math.round(value * 1024))} KB`;
            },
            icon(extension) {
                const ext = String(extension || '').toLowerCase();
                if (ext === 'pdf') return 'ri-file-pdf-2-line text-danger';
                if (['xls', 'xlsx', 'csv'].includes(ext)) return 'ri-file-excel-2-line text-success';
                if (['doc', 'docx'].includes(ext)) return 'ri-file-word-2-line text-primary';
                return 'ri-file-text-line text-muted';
            },
            isImageAttachment,
        },
    };
</script>

<template>
    <Teleport to="body">
        <template v-if="open">
            <div :id="modalId" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" :aria-labelledby="`${modalId}-title`" @click.self="$emit('close')">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 :id="`${modalId}-title`" class="modal-title">
                                {{ items.length > 1 ? 'Clasificar Documentos' : 'Clasificar Documento' }}
                                <span v-if="items.length > 1" class="badge bg-primary-subtle text-primary fs-12 align-middle ms-1">{{ items.length }}</span>
                            </h5>
                            <button type="button" class="btn-close" aria-label="Cerrar" @click="$emit('close')"></button>
                        </div>
                        <div class="modal-body">
                            <div v-if="!types.length" class="alert alert-light border mb-3">
                                Los formularios del tercero no tienen catálogo de documentos: los archivos se guardan sin clasificar.
                            </div>

                            <div class="vstack gap-3">
                                <div v-for="({ row, document }, index) in items" :key="row.uid" class="border rounded p-3">
                                    <!-- Archivo -->
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <img v-if="isImageAttachment(document) && document.preview" :src="document.preview" alt="" class="attachment-classify__thumb rounded border flex-shrink-0">
                                        <div v-else class="avatar-xs flex-shrink-0">
                                            <div class="avatar-title bg-light rounded fs-16"><i :class="icon(document.extension)"></i></div>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <p class="fw-medium mb-0 text-truncate">{{ document.name }}</p>
                                            <p class="text-muted fs-12 mb-0">{{ sizeLabel(document.size) }}<template v-if="document.extension"> · {{ String(document.extension).toUpperCase() }}</template></p>
                                        </div>
                                        <div class="form-check form-switch mb-0 flex-shrink-0" dir="ltr" title="Solo lo ven quienes pueden ver documentos privados del tercero.">
                                            <input :id="`${modalId}-${index}-private`" v-model="row.isPrivate" class="form-check-input" type="checkbox">
                                            <label class="form-check-label fs-12" :for="`${modalId}-${index}-private`">Privado</label>
                                        </div>
                                        <button type="button" class="btn btn-ghost-danger btn-icon btn-sm flex-shrink-0" title="Quitar archivo" aria-label="Quitar archivo" @click="$emit('remove', row.uid)">
                                            <i class="ri-close-line fs-16"></i>
                                        </button>
                                    </div>

                                    <div class="row g-2">
                                        <div v-if="types.length" class="col-md-6">
                                            <label class="form-label fs-12 mb-1">Tipo Documento<span class="text-danger ms-1">*</span></label>
                                            <Select2
                                                v-model="row.typeKey"
                                                :options="types"
                                                value-field="id"
                                                text-field="description"
                                                group-field="group"
                                                placeholder="Seleccione Tipo Documento"
                                                :modal-id="modalId"
                                                :show-validation-error="!!errors[row.uid]?.type"
                                                @change="clearError(row.uid, 'type')"
                                            />
                                        </div>
                                        <div :class="types.length ? 'col-md-6' : 'col-12'">
                                            <label class="form-label fs-12 mb-1" :for="`${modalId}-${index}-description`">Detalle</label>
                                            <input :id="`${modalId}-${index}-description`" v-model="row.description" type="text" maxlength="255" class="form-control" placeholder="Número o referencia del documento">
                                        </div>
                                        <template v-if="typeOf(row)?.hasExpiration">
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 mb-1">Fecha Expedición</label>
                                                <DateField v-model="row.issuedAt" />
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 mb-1">Fecha Vencimiento<span class="text-danger ms-1">*</span></label>
                                                <DateField v-model="row.expiresAt" :min="row.issuedAt || null" :invalid="!!errors[row.uid]?.expiresAt" @change="clearError(row.uid, 'expiresAt')" />
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-link link-secondary me-auto" @click="$emit('close')">Clasificar después</button>
                            <button type="button" class="btn btn-primary" @click="save">
                                <i class="ri-check-line align-bottom me-1"></i>Guardar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-backdrop fade show"></div>
        </template>
    </Teleport>
</template>

<style scoped>
.attachment-classify__thumb {
    width: 2rem;
    height: 2rem;
    object-fit: cover;
}
</style>
