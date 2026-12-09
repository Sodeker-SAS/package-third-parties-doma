<script>
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import { createQualification, isValidAt } from '../../utils/thirdPartyTaxProfile.js';

    /**
     * Configuración Avanzada del perfil tributario (contabilidad): declarante de
     * renta, residencia fiscal, opción art. 383 y condiciones especiales. Nunca es
     * obligatoria para guardar. Sin el permiso `advancedTaxProfile` se ve en solo
     * lectura. Cualquier cambio marca el bloque para guardarse por su ruta.
     */
    export default {
        name: 'TaxAdvancedSection',
        components: { Select2, DateField },
        props: {
            form: { type: Object, required: true },
            options: { type: Object, required: true },
            countries: { type: Array, default: () => [] },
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
            isNonResident() {
                return this.profile?.taxResidencyStatus === 'non_resident';
            },
        },
        watch: {
            'profile.taxResidencyStatus'(status) {
                if (status !== 'non_resident' && this.profile) this.profile.taxResidenceCountryId = '';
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
                this.profile.qualifications.push(createQualification());
                this.touch();
            },
            remove(uid) {
                this.profile.qualifications = this.profile.qualifications.filter((row) => row.uid !== uid);
                this.touch();
            },
        },
    };
</script>

<template>
    <div v-if="profile" @input="touch" @change="touch">
        <div v-if="readonly" class="alert alert-light border mb-3 py-2 fs-12">
            <i class="ri-lock-line align-bottom me-1"></i>Solo contabilidad edita la Configuración Avanzada. No es obligatoria para guardar.
        </div>
        <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Datos Avanzados</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">Declarante Renta</label>
                <Select2 v-model="profile.incomeTaxFiler" :options="options.triState" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="locked" />
            </div>
            <div class="col-md-3">
                <label class="form-label">Residencia Fiscal</label>
                <Select2 v-model="profile.taxResidencyStatus" :options="options.taxResidencyStatuses" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="locked" />
            </div>
            <div v-if="isNonResident" class="col-md-3">
                <label class="form-label">País Residencia<span class="text-danger ms-1">*</span></label>
                <Select2 v-model="profile.taxResidenceCountryId" :options="countries" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="locked" @change="touch" />
            </div>
            <div class="col-md-3">
                <label class="form-label">Opción Art. 383</label>
                <Select2 v-model="profile.article383Option" :options="options.triState" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="locked" />
            </div>
        </div>

        <div class="d-flex align-items-center mb-3">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-0 flex-grow-1">Condiciones Especiales</h6>
            <button v-if="!readonly" type="button" class="btn btn-soft-primary btn-sm" :disabled="disabled" @click="add">
                <i class="ri-add-line align-bottom me-1"></i>Agregar Condición
            </button>
        </div>
        <div v-if="profile.qualifications.length" class="vstack gap-2">
            <div v-for="row in profile.qualifications" :key="row.uid" class="border rounded p-3">
                <div class="row g-2 align-items-end">
                    <div class="col-lg-4">
                        <label class="form-label">Condición</label>
                        <Select2 v-model="row.qualificationCode" :options="options.qualifications" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="locked" />
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label">Soporte Legal</label>
                        <input v-model="row.legalBasis" type="text" maxlength="255" class="form-control" placeholder="Norma, resolución o certificado" :disabled="locked">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Desde</label>
                        <DateField v-model="row.validFrom" :disabled="locked" />
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Hasta</label>
                        <DateField v-model="row.validTo" :min="row.validFrom || null" :disabled="locked" />
                    </div>
                    <div class="col">
                        <input v-model="row.observations" type="text" maxlength="500" class="form-control" placeholder="Observaciones" :disabled="locked">
                    </div>
                    <div class="col-auto d-flex align-items-center gap-2">
                        <span class="badge" :class="isCurrent(row) ? 'bg-success-subtle text-success' : 'bg-light text-muted'">{{ isCurrent(row) ? 'Vigente' : 'No Vigente' }}</span>
                        <button v-if="!readonly" type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar condición" aria-label="Quitar condición" @click="remove(row.uid)">
                            <i class="ri-delete-bin-5-line fs-16"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <p v-else class="text-muted text-center mb-0">Sin condiciones especiales.</p>
    </div>
</template>
