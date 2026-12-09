<script>
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import { createMunicipalProfile, createMunicipalActivity, isValidAt } from '../../utils/thirdPartyTaxProfile.js';

    /**
     * Perfiles municipales de ICA (contabilidad): uno por municipio y vigencia,
     * con contribuyente, agente retenedor y autorretenedor en tres estados,
     * inscripción, régimen y actividades. No tener perfil en un municipio no
     * significa «no aplica ICA». Sin el permiso `advancedTaxProfile`, solo lectura.
     */
    export default {
        name: 'MunicipalIcaSection',
        components: { Select2, DateField },
        props: {
            form: { type: Object, required: true },
            cities: { type: Array, default: () => [] },
            options: { type: Object, required: true },
            readonly: { type: Boolean, default: false },
            disabled: { type: Boolean, default: false },
        },
        computed: {
            profile() {
                return this.form.taxProfile;
            },
            locked() {
                return this.readonly || this.disabled;
            },
            triFields() {
                return [
                    { key: 'isIcaTaxpayer', label: 'Contribuyente ICA' },
                    { key: 'isIcaWithholdingAgent', label: 'Agente Retenedor' },
                    { key: 'isIcaSelfWithholder', label: 'Autorretenedor' },
                ];
            },
        },
        methods: {
            touch() {
                if (!this.readonly && this.profile) this.profile.includesAdvanced = true;
            },
            isCurrent(row) {
                return isValidAt(row);
            },
            add() {
                this.profile.municipalProfiles.push(createMunicipalProfile());
                this.touch();
            },
            remove(uid) {
                this.profile.municipalProfiles = this.profile.municipalProfiles.filter((row) => row.uid !== uid);
                this.touch();
            },
            addActivity(row) {
                row.activities = [...(row.activities ?? []), createMunicipalActivity()];
                this.touch();
            },
            removeActivity(row, index) {
                row.activities = row.activities.filter((_, position) => position !== index);
                this.touch();
            },
        },
    };
</script>

<template>
    <div v-if="profile" @input="touch" @change="touch">
        <div v-if="readonly" class="alert alert-light border mb-3 py-2 fs-12">
            <i class="ri-lock-line align-bottom me-1"></i>Solo contabilidad edita los perfiles municipales.
        </div>
        <div class="d-flex align-items-center mb-3">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-0 flex-grow-1">Perfiles Municipales ICA</h6>
            <button v-if="!readonly" type="button" class="btn btn-soft-primary btn-sm" :disabled="disabled" @click="add">
                <i class="ri-add-line align-bottom me-1"></i>Agregar Municipio
            </button>
        </div>
        <p class="text-muted fs-12">Un municipio sin perfil queda sin determinar: no significa que no aplique ICA.</p>
        <div v-if="profile.municipalProfiles.length" class="d-flex flex-column gap-3">
            <div v-for="row in profile.municipalProfiles" :key="row.uid" class="border p-3 municipal-ica__card">
                <div class="row g-2 align-items-end">
                    <div class="col-lg-4">
                        <label class="form-label">Municipio</label>
                        <Select2 v-model="row.cityId" :options="cities" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="locked" @change="touch" />
                    </div>
                    <div v-for="field in triFields" :key="field.key" class="col-6 col-lg-2">
                        <label class="form-label">{{ field.label }}</label>
                        <Select2 v-model="row[field.key]" :options="options.triState" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="locked" />
                    </div>
                    <div class="col-6 col-lg-2 d-flex justify-content-end align-items-center gap-2">
                        <span class="badge" :class="isCurrent(row) ? 'bg-success-subtle text-success' : 'bg-light text-muted'">{{ isCurrent(row) ? 'Vigente' : 'No Vigente' }}</span>
                        <button v-if="!readonly" type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar municipio" aria-label="Quitar municipio" @click="remove(row.uid)">
                            <i class="ri-delete-bin-5-line fs-16"></i>
                        </button>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label">Número Inscripción</label>
                        <input v-model="row.registrationNumber" type="text" maxlength="40" class="form-control" :disabled="locked">
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label">Régimen</label>
                        <Select2 v-model="row.regimeCode" :options="options.municipalIcaRegimes" value-field="id" text-field="description" placeholder="Sin determinar" :disabled="locked" />
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label">Desde</label>
                        <DateField v-model="row.validFrom" :disabled="locked" />
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label">Hasta</label>
                        <DateField v-model="row.validTo" :min="row.validFrom || null" :disabled="locked" />
                    </div>
                </div>
                <div class="mt-3">
                    <div class="d-flex align-items-center mb-2">
                        <span class="fs-12 fw-medium text-muted flex-grow-1">Actividades ICA</span>
                        <button v-if="!readonly" type="button" class="btn btn-link btn-sm p-0" :disabled="disabled" @click="addActivity(row)">Agregar Actividad</button>
                    </div>
                    <div v-for="(activity, index) in row.activities" :key="activity.uid || index" class="row g-2 mb-2 align-items-center">
                        <div class="col-4 col-lg-2">
                            <input v-model="activity.activityCode" type="text" maxlength="20" class="form-control" placeholder="Código" :disabled="locked">
                        </div>
                        <div class="col">
                            <input v-model="activity.description" type="text" maxlength="255" class="form-control" placeholder="Descripción" :disabled="locked">
                        </div>
                        <div class="col-auto">
                            <div class="form-check mb-0">
                                <input :id="`ica-main-${row.uid}-${index}`" v-model="activity.isMain" class="form-check-input" type="checkbox" :disabled="locked">
                                <label class="form-check-label fs-12" :for="`ica-main-${row.uid}-${index}`">Principal</label>
                            </div>
                        </div>
                        <div v-if="!readonly" class="col-auto">
                            <button type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar actividad" aria-label="Quitar actividad" @click="removeActivity(row, index)">
                                <i class="ri-close-line fs-16"></i>
                            </button>
                        </div>
                    </div>
                    <p v-if="!(row.activities ?? []).length" class="text-muted fs-12 mb-0">Sin actividades.</p>
                </div>
            </div>
        </div>
        <p v-else class="text-muted text-center mb-0">Sin perfiles municipales.</p>
    </div>
</template>

<style scoped>
.municipal-ica__card {
    border-radius: var(--vz-border-radius, 0.25rem);
}
</style>
