<script>
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import RemoteAutocompleteField from '../fields/RemoteAutocompleteField.vue';
    import { createActivity, digitsOnly, CIIU_CODE_LENGTH } from '../../utils/thirdPartyTaxProfile.js';

    /**
     * Actividades económicas (CIIU) del tercero: una principal vigente, la
     * secundaria y otras, con su fecha de inicio y, si terminó, la de fin. Con el
     * catálogo CIIU cargado se elige con el autocompletar de DOMA (por código o
     * descripción, desde dos caracteres); sin él se digita el código de cuatro
     * dígitos.
     */
    export default {
        name: 'TaxActivitiesSection',
        components: { Select2, DateField, RemoteAutocompleteField },
        props: {
            form: { type: Object, required: true },
            options: { type: Object, required: true },
            /** Ruta de búsqueda CIIU de la app (`?q=`). Sin ella, solo se digita el código. */
            searchUrl: { type: String, default: null },
            errors: { type: Object, default: () => ({}) },
            disabled: { type: Boolean, default: false },
        },
        computed: {
            rows() {
                return this.form.taxProfile?.activities ?? [];
            },
            canSearch() {
                return !!this.searchUrl && !!this.options.hasCiiuCatalog;
            },
            mainCount() {
                return this.rows.filter((row) => row.activityType === 'main' && !row.endDate).length;
            },
        },
        methods: {
            add() {
                this.form.taxProfile.activities.push(createActivity(this.mainCount ? 'secondary' : 'main'));
            },
            remove(uid) {
                this.form.taxProfile.activities = this.rows.filter((row) => row.uid !== uid);
            },
            onCodeInput(row) {
                row.ciiuCode = digitsOnly(row.ciiuCode, CIIU_CODE_LENGTH);
                row.description = '';
            },
            /** La actividad guardada, para pintar su etiqueta sin volver a buscar. */
            selected(row) {
                return row.ciiuCode ? { code: row.ciiuCode, description: row.description || row.ciiuCode } : null;
            },
            onPick(row, item) {
                row.description = item?.description ?? '';
            },
        },
    };
</script>

<template>
    <div>
        <div class="d-flex align-items-center mb-3">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-0 flex-grow-1">
                Actividades Económicas<span v-if="rows.length" class="badge bg-light text-muted ms-2">{{ rows.length }}</span>
            </h6>
            <button type="button" class="btn btn-soft-primary btn-sm" :disabled="disabled" @click="add">
                <i class="ri-add-line align-bottom me-1"></i>Agregar Actividad
            </button>
        </div>
        <p v-if="!options.hasCiiuCatalog" class="text-muted fs-12">Sin catálogo CIIU cargado: digite el código de cuatro dígitos.</p>
        <p v-if="mainCount > 1" class="text-danger fs-12">Solo puede haber una actividad principal vigente.</p>
        <div v-if="rows.length" class="vstack gap-2">
            <div v-for="row in rows" :key="row.uid" class="border rounded p-3">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-5">
                        <label class="form-label">Actividad CIIU</label>
                        <RemoteAutocompleteField
                            v-if="canSearch"
                            v-model="row.ciiuCode"
                            :selected="selected(row)"
                            :url="searchUrl"
                            value-field="code"
                            primary-field="description"
                            secondary-field="code"
                            placeholder="Seleccione Actividad CIIU"
                            :disabled="disabled"
                            @change="onPick(row, $event)"
                        />
                        <input
                            v-else
                            v-model="row.ciiuCode"
                            type="text"
                            inputmode="numeric"
                            :maxlength="4"
                            class="form-control"
                            placeholder="0000"
                            :disabled="disabled"
                            @input="onCodeInput(row)"
                        >
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Clase</label>
                        <Select2 v-model="row.activityType" :options="options.activityTypes" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" />
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Inicio</label>
                        <DateField v-model="row.startDate" :disabled="disabled" />
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Fin</label>
                        <DateField v-model="row.endDate" :min="row.startDate || null" placeholder="Vigente" :disabled="disabled" />
                    </div>
                    <div class="col-6 col-lg-1 d-flex justify-content-end">
                        <button type="button" class="btn btn-ghost-danger btn-icon" :disabled="disabled" title="Quitar actividad" aria-label="Quitar actividad" @click="remove(row.uid)">
                            <i class="ri-delete-bin-5-line fs-16"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div v-else class="text-center text-muted py-4">
            <i class="ri-briefcase-4-line fs-36 d-block mb-1"></i>Sin actividades.
        </div>
    </div>
</template>
