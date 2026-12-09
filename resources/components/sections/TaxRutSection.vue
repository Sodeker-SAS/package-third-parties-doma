<script>
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import { digitsOnly } from '../../utils/thirdPartyTaxProfile.js';

    /**
     * Datos RUT del perfil tributario (usuario operativo): tipo de persona,
     * responsabilidad IVA, legislación y datos del formulario RUT. Sin valor = sin
     * determinar. Cuando el tercero ya tiene perfil, un cambio de persona, IVA o
     * legislación rige desde «Vigente desde» y cierra la versión anterior.
     */
    export default {
        name: 'TaxRutSection',
        components: { Select2, DateField },
        emits: ['clear-error'],
        props: {
            form: { type: Object, required: true },
            taxpayerTypes: { type: Array, default: () => [] },
            legislationTypes: { type: Array, default: () => [] },
            options: { type: Object, required: true },
            requirements: { type: Object, required: true },
            errors: { type: Object, default: () => ({}) },
            disabled: { type: Boolean, default: false },
        },
        computed: {
            profile() {
                return this.form.taxProfile;
            },
            personTypes() {
                return this.taxpayerTypes.filter((type) => String(type.code ?? '') !== '00');
            },
            legislations() {
                return this.legislationTypes.filter((type) => String(type.code ?? '') !== '00');
            },
            hasCurrentVersion() {
                return !!this.profile?.currentValidFrom;
            },
            today() {
                return new Date().toISOString().slice(0, 10);
            },
        },
        methods: {
            clearError(field) {
                this.$emit('clear-error', field);
            },
            onRutNumberInput() {
                this.profile.rutFormNumber = digitsOnly(this.profile.rutFormNumber, 30);
            },
        },
    };
</script>

<template>
    <div v-if="profile">
        <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Clasificación</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-4" data-form-error-anchor="taxpayerTypeId">
                <label class="form-label">Tipo Persona</label>
                <Select2
                    v-model="form.taxpayerTypeId"
                    :options="personTypes"
                    value-field="id"
                    text-field="description"
                    placeholder="Sin determinar"
                    :disabled="disabled"
                    :show-validation-error="!!errors.taxpayerTypeId"
                    @change="clearError('taxpayerTypeId')"
                />
                <span class="text-muted fs-12">Persona natural o jurídica según el RUT. Puede haber persona natural con NIT.</span>
            </div>
            <div class="col-md-4" data-form-error-anchor="vatResponsibility">
                <label class="form-label">Responsabilidad IVA<span v-if="requirements.vatResponsibility" class="text-danger ms-1">*</span></label>
                <Select2
                    v-model="form.vatResponsibility"
                    :options="options.vatResponsibilities"
                    value-field="id"
                    text-field="description"
                    placeholder="Sin determinar"
                    :disabled="disabled"
                    :show-validation-error="!!errors.vatResponsibility"
                    @change="clearError('vatResponsibility')"
                />
            </div>
            <div class="col-md-4" data-form-error-anchor="legislationTypeId">
                <label class="form-label">Tipo Legislación<span v-if="requirements.legislationTypeId" class="text-danger ms-1">*</span></label>
                <Select2
                    v-model="form.legislationTypeId"
                    :options="legislations"
                    value-field="id"
                    text-field="description"
                    placeholder="Sin determinar"
                    :disabled="disabled"
                    :show-validation-error="!!errors.legislationTypeId"
                    @change="clearError('legislationTypeId')"
                />
            </div>
            <div v-if="hasCurrentVersion" class="col-md-4" data-form-error-anchor="taxProfile.effectiveDate">
                <label class="form-label" for="tax-profile-effective-date">Vigente Desde</label>
                <DateField
                    id="tax-profile-effective-date"
                    v-model="profile.effectiveDate"
                    :min="profile.currentValidFrom || null"
                    :max="today"
                    placeholder="Hoy"
                    :disabled="disabled"
                    :invalid="!!errors['taxProfile.effectiveDate']"
                    @change="clearError('taxProfile.effectiveDate')"
                />
                <span class="text-muted fs-12">Rige para los cambios de persona, IVA o legislación. Vacío: hoy. Versión vigente desde {{ profile.currentValidFrom }}.</span>
            </div>
        </div>

        <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Documento RUT</h6>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label" for="tax-profile-rut-number">Número Formulario</label>
                <input id="tax-profile-rut-number" v-model="profile.rutFormNumber" type="text" inputmode="numeric" maxlength="30" class="form-control" placeholder="Ingrese Número Formulario" :disabled="disabled" @input="onRutNumberInput">
            </div>
            <div class="col-md-3">
                <label class="form-label">Concepto Formulario</label>
                <Select2 v-model="profile.rutFormConcept" :options="options.rutFormConcepts" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" />
            </div>
            <div class="col-md-3">
                <label class="form-label" for="tax-profile-rut-date">Fecha Documento</label>
                <DateField id="tax-profile-rut-date" v-model="profile.rutDocumentDate" :max="today" :disabled="disabled" />
            </div>
            <div class="col-md-3">
                <label class="form-label" for="tax-profile-rut-generated">Fecha Generación</label>
                <DateField id="tax-profile-rut-generated" v-model="profile.rutGeneratedAt" :max="today" :disabled="disabled" />
            </div>
        </div>
    </div>
</template>
