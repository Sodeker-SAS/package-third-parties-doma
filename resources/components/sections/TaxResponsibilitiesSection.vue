<script>
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import { createResponsibility, isValidAt } from '../../utils/thirdPartyTaxProfile.js';
    import { incompatibleTaxRegimeTypeIds } from '../../utils/thirdPartyFormRules.js';

    /**
     * Responsabilidades del RUT (casilla 53) con su vigencia, origen y
     * observaciones. Las incompatibles con las vigentes (pares del catálogo) no se
     * pueden agregar; el backend valida además que no se crucen vigencias.
     */
    export default {
        name: 'TaxResponsibilitiesSection',
        components: { Select2, DateField },
        emits: ['clear-error'],
        props: {
            form: { type: Object, required: true },
            taxRegimeTypes: { type: Array, required: true },
            options: { type: Object, required: true },
            requirements: { type: Object, required: true },
            errors: { type: Object, default: () => ({}) },
            disabled: { type: Boolean, default: false },
        },
        computed: {
            rows() {
                return this.form.taxProfile?.responsibilities ?? [];
            },
            regimes() {
                return this.taxRegimeTypes.filter((type) => String(type.code ?? '') !== '00');
            },
        },
        methods: {
            isCurrent(row) {
                return isValidAt(row);
            },
            /** Ids que no se pueden elegir en una fila: las incompatibles con las otras vigentes y las repetidas vigentes. */
            blockedIdsFor(row) {
                const others = this.rows
                    .filter((other) => other.uid !== row.uid && other.taxRegimeTypeId && isValidAt(other))
                    .map((other) => Number(other.taxRegimeTypeId));
                return [...new Set([...others, ...incompatibleTaxRegimeTypeIds(others, this.options.incompatibilities)])]
                    .filter((id) => id !== Number(row.taxRegimeTypeId));
            },
            regimeText(option) {
                return `${option.code} ${option.description}`;
            },
            add() {
                this.form.taxProfile.responsibilities.push(createResponsibility());
                this.$emit('clear-error', 'taxRegimeTypeId');
            },
            remove(uid) {
                this.form.taxProfile.responsibilities = this.rows.filter((row) => row.uid !== uid);
            },
        },
    };
</script>

<template>
    <div data-form-error-anchor="taxRegimeTypeId">
        <div class="d-flex align-items-center mb-3">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-0 flex-grow-1">
                Responsabilidades RUT<span v-if="requirements.taxRegimeTypeId" class="text-danger ms-1">*</span>
            </h6>
            <button type="button" class="btn btn-soft-primary btn-sm" :disabled="disabled" @click="add">
                <i class="ri-add-line align-bottom me-1"></i>Agregar Responsabilidad
            </button>
        </div>
        <p v-if="errors.taxRegimeTypeId" class="text-danger fs-12">Agregue al menos una responsabilidad vigente.</p>
        <div v-if="rows.length" class="vstack gap-2">
            <div v-for="row in rows" :key="row.uid" class="border rounded p-3">
                <div class="row g-2 align-items-end">
                    <div class="col-lg-4">
                        <label class="form-label">Responsabilidad</label>
                        <Select2
                            v-model="row.taxRegimeTypeId"
                            :options="regimes"
                            value-field="id"
                            :text-template="regimeText"
                            :enable-disabled-options="true"
                            :disabled-option-ids="blockedIdsFor(row)"
                            placeholder="Seleccione..."
                            :disabled="disabled"
                            @change="$emit('clear-error', 'taxRegimeTypeId')"
                        />
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Desde</label>
                        <DateField v-model="row.validFrom" :disabled="disabled" />
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Hasta</label>
                        <DateField v-model="row.validTo" :min="row.validFrom || null" :disabled="disabled" />
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Origen</label>
                        <Select2 v-model="row.source" :options="options.responsibilitySources" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" />
                    </div>
                    <div class="col-6 col-lg-2 d-flex align-items-center justify-content-end gap-2">
                        <span class="badge" :class="isCurrent(row) ? 'bg-success-subtle text-success' : 'bg-light text-muted'">{{ isCurrent(row) ? 'Vigente' : 'No Vigente' }}</span>
                        <button type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar responsabilidad" aria-label="Quitar responsabilidad" @click="remove(row.uid)">
                            <i class="ri-delete-bin-5-line fs-16"></i>
                        </button>
                    </div>
                    <div class="col-12">
                        <input v-model="row.observations" type="text" maxlength="500" class="form-control" placeholder="Observaciones" :disabled="disabled">
                    </div>
                </div>
            </div>
        </div>
        <p v-else class="text-muted text-center mb-0">Sin responsabilidades.</p>
    </div>
</template>
