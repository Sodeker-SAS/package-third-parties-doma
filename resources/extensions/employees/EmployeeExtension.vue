<script>
    import Select2 from '../../components/fields/Select2.vue';
    import RemoteAutocompleteField from '../../components/fields/RemoteAutocompleteField.vue';
    import DateField from '../../components/fields/DateField.vue';
    import { EMPLOYEES_FORM, ALWAYS_REQUIRED, BANK_TYPE, SOCIAL_SECURITY, createEmployeeState, createFamilyMember } from './employeeExtension.js';
    import { thirdPartySearchUrl } from '../../utils/baseThirdPartyTypes.js';

    /**
     * Pestaña Colaborador del tercero (extensión `employees`). Pinta una sección
     * por vez: Datos Personales, Entidades o Familiares. Los obligatorios salen del
     * catálogo; los contratos no van aquí: los crea solo el módulo Contratos de Iris.
     */
    export default {
        name: 'EmployeeExtension',
        components: { Select2, RemoteAutocompleteField, DateField },
        emits: ['clear-error'],
        props: {
            form: { type: Object, required: true },
            section: { type: String, required: true },
            definition: { type: Object, default: null },
            requirements: { type: Object, default: () => ({}) },
            errors: { type: Object, default: () => ({}) },
            disabled: { type: Boolean, default: false },
            /** `{ genders, bloodTypes, accountTypes, contributingTypes, arlLevels, kinships }`. */
            options: { type: Object, default: () => ({}) },
            /** `{ costCenters, entities }`: rutas de búsqueda de la app. */
            urls: { type: Object, default: () => ({}) },
        },
        data() {
            return {
                bankType: BANK_TYPE,
                arl: SOCIAL_SECURITY.find((entity) => entity.key === 'arl'),
                /** La ARL va aparte, con su nivel de riesgo; en la tabla quedan las demás. */
                otherEntities: SOCIAL_SECURITY.filter((entity) => entity.key !== 'arl'),
                today: new Date().toISOString().slice(0, 10),
            };
        },
        computed: {
            /** Lo crea el formulario al abrir la pestaña (`ensureThirdPartyExtensionStates`). */
            state() {
                return this.form.extensions?.[EMPLOYEES_FORM] ?? createEmployeeState();
            },
            /** Opción elegida en cada selector con búsqueda. */
            selected() {
                if (!this.state.selected) this.state.selected = {};
                return this.state.selected;
            },
            arlLevels() {
                return (this.options.arlLevels ?? []).map((level) => ({ ...level, description: level.value ? `${level.description} (${level.value}%)` : level.description }));
            },
        },
        methods: {
            /** El formulario del catálogo trae solo los campos que la empresa puede usar. */
            hasField(field) {
                return (this.definition?.fields ?? []).some((item) => item.code === field);
            },
            isRequired(field) {
                return ALWAYS_REQUIRED.includes(field) || !!this.requirements[field];
            },
            /** Buscador de entidades limitado al tipo tercero del campo (Banco, EPS, ARL…). */
            entityUrl(typeCode) {
                return thirdPartySearchUrl(this.urls.entities, [typeCode]);
            },
            hasError(field) {
                return !!this.errors[`${EMPLOYEES_FORM}.${field}`];
            },
            clear(field) {
                this.$emit('clear-error', `${EMPLOYEES_FORM}.${field}`);
            },
            addFamilyMember() {
                this.state.familyMembers.push(createFamilyMember());
                this.clear('familyMembers');
            },
            removeFamilyMember(memberUid) {
                this.state.familyMembers = this.state.familyMembers.filter((member) => member.uid !== memberUid);
                this.clear('familyMembers');
            },
        },
    };
</script>

<template>
    <div>
        <!-- Datos Personales -->
        <template v-if="section === 'personal'">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Datos Personales</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4" data-form-error-anchor="employees.birthDate">
                    <label class="form-label">Fecha Nacimiento<span v-if="isRequired('birthDate')" class="text-danger ms-1">*</span></label>
                    <DateField v-model="state.birthDate" :max="today" :invalid="hasError('birthDate')" :disabled="disabled" @change="clear('birthDate')" />
                </div>
                <div class="col-md-4" data-form-error-anchor="employees.genderId">
                    <label class="form-label">Género<span v-if="isRequired('genderId')" class="text-danger ms-1">*</span></label>
                    <Select2 v-model="state.genderId" :options="options.genders ?? []" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" :show-validation-error="hasError('genderId')" @change="clear('genderId')" />
                </div>
                <div class="col-md-4" data-form-error-anchor="employees.bloodTypeId">
                    <label class="form-label">Tipo Sangre<span v-if="isRequired('bloodTypeId')" class="text-danger ms-1">*</span></label>
                    <Select2 v-model="state.bloodTypeId" :options="options.bloodTypes ?? []" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" :show-validation-error="hasError('bloodTypeId')" @change="clear('bloodTypeId')" />
                </div>
                <!-- Solo si la empresa tiene SAT y centros de costos activos (el catálogo lo quita si no) -->
                <div v-if="hasField('costCenterCode')" class="col-md-6" data-form-error-anchor="employees.costCenterCode">
                    <label class="form-label">Centro Costos<span v-if="isRequired('costCenterCode')" class="text-danger ms-1">*</span></label>
                    <RemoteAutocompleteField v-model="state.costCenterCode" v-model:selected="selected.costCenterCode" :url="urls.costCenters" value-field="code" primary-field="name" secondary-field="code" placeholder="Seleccione Centro Costos" :disabled="disabled" :invalid="hasError('costCenterCode')" @change="clear('costCenterCode')" />
                </div>
                <div class="col-md-6" data-form-error-anchor="employees.payrollEmail">
                    <label class="form-label" for="employee-payroll-email">Correo Nómina<span v-if="isRequired('payrollEmail')" class="text-danger ms-1">*</span></label>
                    <input id="employee-payroll-email" v-model="state.payrollEmail" type="email" maxlength="150" class="form-control" placeholder="correo@empresa.com" :class="{ 'form-control--validation-error': hasError('payrollEmail') }" :disabled="disabled" @input="clear('payrollEmail')">
                    <span class="text-muted fs-12">A este correo llega el desprendible y el acceso a DOMA.</span>
                </div>
            </div>
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Tallas Dotación</h6>
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="employee-pants">Pantalón</label>
                    <input id="employee-pants" v-model="state.pants" type="text" maxlength="20" class="form-control" placeholder="Ej.: 32" :disabled="disabled">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="employee-shirts">Camisa</label>
                    <input id="employee-shirts" v-model="state.shirts" type="text" maxlength="20" class="form-control" placeholder="Ej.: M" :disabled="disabled">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="employee-shoes">Zapatos</label>
                    <input id="employee-shoes" v-model="state.shoes" type="text" maxlength="20" class="form-control" placeholder="Ej.: 40" :disabled="disabled">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Fecha Tallas</label>
                    <DateField v-model="state.sizesDate" :max="today" :disabled="disabled" />
                </div>
            </div>
        </template>

        <!-- Entidades -->
        <template v-else-if="section === 'entities'">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Pago Nómina</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6" data-form-error-anchor="employees.bankId">
                    <label class="form-label">Banco<span v-if="isRequired('bankId')" class="text-danger ms-1">*</span></label>
                    <RemoteAutocompleteField v-model="state.bankId" v-model:selected="selected.bankId" :url="entityUrl(bankType)" placeholder="Seleccione Banco" :disabled="disabled" :invalid="hasError('bankId')" @change="clear('bankId')" />
                </div>
                <div class="col-6 col-md-3" data-form-error-anchor="employees.accountTypeId">
                    <label class="form-label">Tipo Cuenta<span v-if="isRequired('accountTypeId')" class="text-danger ms-1">*</span></label>
                    <Select2 v-model="state.accountTypeId" :options="options.accountTypes ?? []" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" :show-validation-error="hasError('accountTypeId')" @change="clear('accountTypeId')" />
                </div>
                <div class="col-6 col-md-3" data-form-error-anchor="employees.accountNumber">
                    <label class="form-label" for="employee-account-number">Número Cuenta<span v-if="isRequired('accountNumber')" class="text-danger ms-1">*</span></label>
                    <input id="employee-account-number" v-model="state.accountNumber" type="text" inputmode="numeric" maxlength="40" class="form-control" placeholder="Solo números" :class="{ 'form-control--validation-error': hasError('accountNumber') }" :disabled="disabled" @input="state.accountNumber = String(state.accountNumber || '').replace(/[^0-9-]/g, ''); clear('accountNumber')">
                </div>
            </div>

            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Seguridad Social</h6>
            <!-- Tipo y subtipo de cotizante: ocultos por ahora, como en Iris. El estado los
                 conserva, así que al editar se guarda el valor que ya tenía. -->
            <!-- La ARL va aparte: es la única entidad con nivel de riesgo. -->
            <div class="row g-3 mb-3">
                <div class="col-md-6" :data-form-error-anchor="`employees.${arl.field}`">
                    <label class="form-label">{{ arl.label }}<span v-if="isRequired(arl.field)" class="text-danger ms-1">*</span></label>
                    <RemoteAutocompleteField v-model="state[arl.field]" v-model:selected="selected[arl.field]" :url="entityUrl(arl.type)" :placeholder="`Seleccione ${arl.label}`" :disabled="disabled" :invalid="hasError(arl.field)" @change="clear(arl.field)" />
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Fecha Afiliación</label>
                    <DateField v-model="state[arl.date]" :max="today" :disabled="disabled" />
                </div>
                <div class="col-6 col-md-3" data-form-error-anchor="employees.levelArl">
                    <label class="form-label">Nivel Riesgo<span v-if="isRequired('levelArl')" class="text-danger ms-1">*</span></label>
                    <Select2 v-model="state.levelArl" :options="arlLevels" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" :show-validation-error="hasError('levelArl')" @change="clear('levelArl')" />
                </div>
            </div>
            <!-- Una fila por entidad con las mismas columnas: los campos quedan alineados entre filas. -->
            <div class="border rounded">
                <div class="d-none d-lg-block bg-light border-bottom px-3 py-2">
                    <div class="row g-3 text-muted fs-12 fw-semibold">
                        <div class="col-lg-3">Subsistema</div>
                        <div class="col-lg-6">Entidad</div>
                        <div class="col-lg-3">Fecha Afiliación</div>
                    </div>
                </div>
                <div v-for="(entity, index) in otherEntities" :key="entity.key" class="px-3 py-2" :class="{ 'border-top': index > 0 }">
                    <div class="row g-2 g-lg-3 align-items-center">
                        <div class="col-12 col-lg-3">
                            <p class="fw-medium mb-0">{{ entity.label }}<span v-if="isRequired(entity.field)" class="text-danger ms-1">*</span></p>
                            <p class="text-muted fs-12 mb-0">{{ entity.description }}</p>
                        </div>
                        <div class="col-12 col-md-8 col-lg-6" :data-form-error-anchor="`employees.${entity.field}`">
                            <label class="form-label d-lg-none">Entidad</label>
                            <RemoteAutocompleteField v-model="state[entity.field]" v-model:selected="selected[entity.field]" :url="entityUrl(entity.type)" :placeholder="`Seleccione ${entity.label}`" :disabled="disabled" :invalid="hasError(entity.field)" @change="clear(entity.field)" />
                        </div>
                        <div class="col-12 col-md-4 col-lg-3">
                            <label class="form-label d-lg-none">Fecha Afiliación</label>
                            <DateField v-model="state[entity.date]" :max="today" :disabled="disabled" />
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Familiares -->
        <template v-else-if="section === 'family'">
            <div class="d-flex align-items-center mb-3" data-form-error-anchor="employees.familyMembers">
                <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-0 flex-grow-1">
                    Grupo Familiar<span v-if="state.familyMembers.length" class="badge bg-light text-muted ms-2">{{ state.familyMembers.length }}</span>
                </h6>
                <button type="button" class="btn btn-soft-primary btn-sm" :disabled="disabled" @click="addFamilyMember">
                    <i class="ri-add-line align-bottom me-1"></i>Agregar Familiar
                </button>
            </div>
            <p v-if="hasError('familyMembers')" class="text-danger fs-12">Cada familiar necesita identificación, nombre y parentesco.</p>
            <div v-if="state.familyMembers.length" class="vstack gap-2">
                <div v-for="member in state.familyMembers" :key="member.uid" class="border rounded p-3">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Identificación<span class="text-danger ms-1">*</span></label>
                            <input v-model="member.identification" type="text" maxlength="20" class="form-control" placeholder="Número" :disabled="disabled" @input="clear('familyMembers')">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Nombre Completo<span class="text-danger ms-1">*</span></label>
                            <input v-model="member.fullName" type="text" maxlength="150" class="form-control" placeholder="Nombres y apellidos" :disabled="disabled" @input="clear('familyMembers')">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Parentesco<span class="text-danger ms-1">*</span></label>
                            <Select2 v-model="member.kinship" :options="options.kinships ?? []" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" @change="clear('familyMembers')" />
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Género</label>
                            <Select2 v-model="member.genderId" :options="options.genders ?? []" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" />
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Teléfono</label>
                            <input v-model="member.phone" type="text" inputmode="numeric" maxlength="20" class="form-control" placeholder="Solo números" :disabled="disabled" @input="member.phone = String(member.phone || '').replace(/\D/g, '')">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Fecha Nacimiento</label>
                            <DateField v-model="member.birthDate" :max="today" :disabled="disabled" />
                        </div>
                        <div class="col-md-3 d-flex align-items-end justify-content-between gap-2">
                            <div>
                                <div class="form-check form-switch mb-1" dir="ltr">
                                    <input :id="`eps-${member.uid}`" v-model="member.isEpsBeneficiary" class="form-check-input" type="checkbox" :disabled="disabled">
                                    <label class="form-check-label" :for="`eps-${member.uid}`">Beneficiario EPS</label>
                                </div>
                                <div class="form-check form-switch mb-0" dir="ltr">
                                    <input :id="`ccf-${member.uid}`" v-model="member.isCcfBeneficiary" class="form-check-input" type="checkbox" :disabled="disabled">
                                    <label class="form-check-label" :for="`ccf-${member.uid}`">Beneficiario Caja</label>
                                </div>
                            </div>
                            <button type="button" class="btn btn-ghost-danger btn-icon btn-sm" :disabled="disabled" title="Quitar familiar" aria-label="Quitar familiar" @click="removeFamilyMember(member.uid)">
                                <i class="ri-delete-bin-5-line fs-16"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div v-else class="text-center text-muted py-4">
                <i class="ri-group-line fs-36 d-block mb-1"></i>Sin familiares.
            </div>
        </template>
    </div>
</template>
