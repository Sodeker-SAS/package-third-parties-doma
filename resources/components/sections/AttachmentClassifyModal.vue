<script>
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import { documentCategoryOptions } from '../../utils/thirdPartyAttachments.js';

    let sequence = 0;

    /**
     * Clasificar un documento del tercero: primero la categoría, luego el tipo de
     * esa categoría (del catálogo de los formularios que aplican), un detalle
     * opcional y, si el tipo vence, las fechas de expedición y vencimiento.
     * Con varios archivos nuevos se clasifican uno tras otro (`position`/`total`).
     */
    export default {
        name: 'AttachmentClassifyModal',
        components: { Select2, DateField },
        emits: ['save', 'skip', 'close'],
        props: {
            /** Documento a clasificar (pendiente de subir). */
            document: { type: Object, default: null },
            forms: { type: Array, default: () => [] },
            position: { type: Number, default: 1 },
            total: { type: Number, default: 1 },
        },
        data() {
            sequence += 1;
            return {
                modalId: `attachment-classify-modal-${sequence}`,
                categoryKey: '',
                typeCode: '',
                description: '',
                issuedAt: '',
                expiresAt: '',
                isPrivate: false,
                errors: {},
            };
        },
        computed: {
            categories() {
                return documentCategoryOptions(this.forms);
            },
            category() {
                return this.categories.find((option) => option.id === this.categoryKey) ?? null;
            },
            types() {
                return (this.category?.types ?? []).map((type) => ({ id: type.code, description: type.name, hasExpiration: !!type.hasExpiration }));
            },
            type() {
                return this.types.find((option) => option.id === this.typeCode) ?? null;
            },
            sizeLabel() {
                const value = Number(this.document?.size) || 0;
                return value >= 1 ? `${value.toFixed(2)} MB` : `${Math.max(1, Math.round(value * 1024))} KB`;
            },
        },
        watch: {
            document: {
                immediate: true,
                handler(document) {
                    if (!document) return;
                    this.categoryKey = document.typeCode ? `${document.formCode}|${document.categoryCode}` : '';
                    this.typeCode = document.typeCode ?? '';
                    this.description = document.description ?? '';
                    this.issuedAt = document.issuedAt ?? '';
                    this.expiresAt = document.expiresAt ?? '';
                    this.isPrivate = !!document.isPrivate;
                    this.errors = {};
                },
            },
            categoryKey(next, previous) {
                if (previous !== undefined && next !== previous && !this.types.some((type) => type.id === this.typeCode)) {
                    this.typeCode = '';
                }
            },
        },
        methods: {
            save() {
                const errors = {};
                if (this.categories.length && !this.categoryKey) errors.category = true;
                if (this.categories.length && !this.typeCode) errors.type = true;
                if (this.type?.hasExpiration && !this.expiresAt) errors.expiresAt = true;
                if (this.issuedAt && this.expiresAt && this.expiresAt < this.issuedAt) errors.expiresAt = true;
                this.errors = errors;
                if (Object.keys(errors).length) return;

                this.$emit('save', {
                    formCode: this.category?.formCode ?? null,
                    categoryCode: this.category?.categoryCode ?? null,
                    typeCode: this.typeCode || null,
                    description: this.description.trim() || null,
                    issuedAt: this.type?.hasExpiration ? (this.issuedAt || null) : null,
                    expiresAt: this.type?.hasExpiration ? (this.expiresAt || null) : null,
                    isPrivate: this.isPrivate,
                });
            },
        },
    };
</script>

<template>
    <Teleport to="body">
        <template v-if="document">
            <div :id="modalId" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" :aria-labelledby="`${modalId}-title`" @click.self="$emit('close')">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 :id="`${modalId}-title`" class="modal-title">
                                Clasificar Documento
                                <span v-if="total > 1" class="text-muted fs-13 fw-normal ms-1">{{ position }} de {{ total }}</span>
                            </h5>
                            <button type="button" class="btn-close" aria-label="Cerrar" @click="$emit('close')"></button>
                        </div>
                        <div class="modal-body">
                            <!-- Archivo -->
                            <div class="d-flex align-items-center gap-3 p-3 bg-light rounded mb-4">
                                <div class="avatar-sm flex-shrink-0">
                                    <div class="avatar-title bg-white text-primary rounded fs-20"><i class="ri-file-text-line"></i></div>
                                </div>
                                <div class="min-w-0">
                                    <p class="fw-medium mb-0 text-truncate">{{ document.name }}</p>
                                    <p class="text-muted fs-12 mb-0">{{ sizeLabel }}<template v-if="document.extension"> · {{ String(document.extension).toUpperCase() }}</template></p>
                                </div>
                            </div>

                            <div v-if="!categories.length" class="alert alert-light border mb-0">
                                Los formularios del tercero no tienen catálogo de documentos: el archivo se guarda sin clasificar.
                            </div>
                            <div v-else class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Categoría<span class="text-danger ms-1">*</span></label>
                                    <Select2
                                        v-model="categoryKey"
                                        :options="categories"
                                        value-field="id"
                                        text-field="description"
                                        placeholder="Seleccione..."
                                        :modal-id="modalId"
                                        :show-validation-error="!!errors.category"
                                        @change="errors.category = false"
                                    />
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Tipo Documento<span class="text-danger ms-1">*</span></label>
                                    <!-- Sin :key: Select2 se reinicia solo cuando cambian las opciones. Recrearlo
                                         por key deja el select fuera del DOM, porque Vue lo inserta junto al
                                         contenedor que Select2 acaba de destruir. -->
                                    <Select2
                                        v-model="typeCode"
                                        :options="types"
                                        value-field="id"
                                        text-field="description"
                                        :placeholder="categoryKey ? 'Seleccione...' : 'Elija primero la categoría'"
                                        :disabled="!categoryKey"
                                        :modal-id="modalId"
                                        :show-validation-error="!!errors.type"
                                        @change="errors.type = false"
                                    />
                                </div>
                                <div class="col-12">
                                    <label class="form-label" :for="`${modalId}-description`">Detalle <span class="text-muted fw-normal">(opcional)</span></label>
                                    <input :id="`${modalId}-description`" v-model="description" type="text" maxlength="255" class="form-control" placeholder="Ej.: número del documento o lo que identifique el archivo">
                                </div>
                                <template v-if="type?.hasExpiration">
                                    <div class="col-md-6">
                                        <label class="form-label">Fecha Expedición</label>
                                        <DateField v-model="issuedAt" />
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Fecha Vencimiento<span class="text-danger ms-1">*</span></label>
                                        <DateField v-model="expiresAt" :min="issuedAt || null" :invalid="!!errors.expiresAt" @change="errors.expiresAt = false" />
                                    </div>
                                </template>
                            </div>

                            <div class="form-check form-switch form-switch-md mt-4 mb-0" dir="ltr">
                                <input :id="`${modalId}-private`" v-model="isPrivate" class="form-check-input" type="checkbox">
                                <label class="form-check-label" :for="`${modalId}-private`">Documento privado</label>
                                <span class="d-block text-muted fs-12">Solo lo ven quienes pueden ver documentos privados del tercero.</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button v-if="total > 1" type="button" class="btn btn-link link-secondary me-auto" @click="$emit('skip')">Clasificar después</button>
                            <button type="button" class="btn btn-light" @click="$emit('close')">Cancelar</button>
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
