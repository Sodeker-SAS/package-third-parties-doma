<script>
    import Select2 from '../../components/fields/Select2.vue';
    import RemoteAutocompleteField from '../../components/fields/RemoteAutocompleteField.vue';
    import DateField from '../../components/fields/DateField.vue';
    import '../../components/grid.css';
    import AutocompleteCreatableInput from '../../components/fields/AutocompleteCreatableInput.vue';
    import { emailAvatarInitial, emailAvatarStyle, suggestEmail } from '../../utils/thirdPartyEmails.js';
    import { EMPLOYEES_FORM, ALWAYS_REQUIRED, BANK_TYPE, SOCIAL_SECURITY, createEmployeeState, createFamilyMember } from './employeeExtension.js';
    import { thirdPartySearchUrl } from '../../utils/thirdPartySearchUrl.js';

    /** Alto mínimo de la lista de familiares con scroll, aunque la pantalla sea muy baja. */
    const MIN_SCROLL_HEIGHT = 150;

    /**
     * Pestaña Colaborador del tercero (extensión `employees`). Pinta una sección
     * por vez: Datos Personales, Entidades o Familiares. Los obligatorios salen del
     * catálogo; los contratos no van aquí: los crea solo el módulo Contratos de Iris.
     */
    export default {
        name: 'EmployeeExtension',
        components: { Select2, RemoteAutocompleteField, DateField, AutocompleteCreatableInput },
        mounted() {
            if (this.section !== 'family') return;
            this.$nextTick(this.observeFamilyScroll);
            window.addEventListener('resize', this.measureFamilyScroll);
        },
        // La lista aparece con el primer familiar: se observa la tabla nueva y se mide tras cada render.
        updated() {
            if (this.section !== 'family') return;
            this.observeFamilyScroll();
            this.measureFamilyScroll();
        },
        beforeUnmount() {
            clearTimeout(this.familyModalTimer);
            if (this.familyDraft) document.body.classList.remove('modal-open');
            window.removeEventListener('resize', this.measureFamilyScroll);
            this.familyScrollObserver?.disconnect();
        },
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
            /** `{ costCenters, entities, emails }`: rutas de búsqueda de la app. */
            urls: { type: Object, default: () => ({}) },
        },
        data() {
            return {
                bankType: BANK_TYPE,
                arl: SOCIAL_SECURITY.find((entity) => entity.key === 'arl'),
                /** La ARL va aparte, con su nivel de riesgo; en la tabla quedan las demás. */
                otherEntities: SOCIAL_SECURITY.filter((entity) => entity.key !== 'arl'),
                today: new Date().toISOString().slice(0, 10),
                /** Modal de familiar: `null` cerrado; si no, el borrador y si edita uno existente. */
                familyDraft: null,
                familyEditing: null,
                /** El modal abierto para consultar (sin editar) un familiar. */
                familyViewing: false,
                familyDraftTouched: false,
                /** Clase `show` del modal: entra un instante después de montarlo y sale antes de quitarlo (transición de Bootstrap). */
                familyModalShown: false,
                familyModalTimer: null,
                familyModalId: `employee-family-modal-${Math.random().toString(36).slice(2, 8)}`,
                /** Alto máximo de la lista de familiares (px) al llegar al borde de la tarjeta; null, sin scroll. */
                familyScrollHeight: null,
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
            /**
             * Correo de nómina en el buscador de correos: se guarda como texto
             * (`payrollEmail`) y la opción elegida queda en `selected` para pintar
             * «Nuevo» o «Inactivo». Si el texto cambió por fuera (p. ej. al usar un
             * tercero existente), se muestra el texto solo.
             */
            payrollEmailSelection: {
                get() {
                    const email = this.state.payrollEmail ?? '';
                    if (!email) return null;
                    const picked = this.selected.payrollEmail;
                    if (picked?.label === email) return picked;
                    return { id: null, label: email, isNew: false, inactive: false };
                },
                set(value) {
                    this.selected.payrollEmail = value ?? null;
                    this.state.payrollEmail = value?.label ?? '';
                    this.clear('payrollEmail');
                },
            },
            /** Campos obligatorios del familiar que faltan en el borrador. */
            familyDraftMissing() {
                const draft = this.familyDraft;
                if (!draft) return {};
                return {
                    identification: !String(draft.identification ?? '').trim(),
                    fullName: !String(draft.fullName ?? '').trim(),
                    kinship: draft.kinship === '' || draft.kinship === null || draft.kinship === undefined,
                };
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
            avatarInitial: emailAvatarInitial,
            avatarStyle: emailAvatarStyle,
            suggestEmail,
            hasError(field) {
                return !!this.errors[`${EMPLOYEES_FORM}.${field}`];
            },
            /**
             * Entidad en rojo: por la última validación o, al momento, si ya tiene
             * fecha de afiliación y todavía no tiene entidad (como los correos).
             */
            entityHasError(entity) {
                if (this.hasError(entity.field)) return true;
                return !this.state[entity.field] && !!this.state[entity.date];
            },
            clear(field) {
                this.$emit('clear-error', `${EMPLOYEES_FORM}.${field}`);
            },
            /** Abre el modal vacío o con una copia del familiar a editar. */
            openFamilyModal(member = null) {
                if (this.disabled) return;
                this.familyViewing = false;
                this.familyEditing = member?.uid ?? null;
                this.familyDraft = member ? { ...member } : createFamilyMember();
                this.familyDraftTouched = false;
                this.showFamilyModal(`${this.familyModalId}-id`);
            },
            /** Abre el modal en consulta: todos los datos del familiar, sin editar. */
            viewFamilyMember(member) {
                this.familyViewing = true;
                this.familyEditing = member.uid;
                this.familyDraft = { ...member };
                this.familyDraftTouched = false;
                this.showFamilyModal(this.familyModalId);
            },
            /** Monta el modal sin `show` y se la pone en el siguiente cuadro, para que se anime. */
            showFamilyModal(focusId) {
                clearTimeout(this.familyModalTimer);
                document.body.classList.add('modal-open');
                this.$nextTick(() => requestAnimationFrame(() => {
                    this.familyModalShown = true;
                    document.getElementById(focusId)?.focus({ preventScroll: true });
                }));
            },
            /** Desde la consulta, pasa a editar el mismo familiar. */
            editViewedFamilyMember() {
                if (this.disabled) return;
                this.familyViewing = false;
                this.$nextTick(() => document.getElementById(`${this.familyModalId}-id`)?.focus());
            },
            /** Quita `show` (se anima la salida) y desmonta el modal al terminar. */
            closeFamilyModal() {
                if (!this.familyDraft) return;
                this.familyModalShown = false;
                clearTimeout(this.familyModalTimer);
                this.familyModalTimer = setTimeout(() => {
                    this.familyDraft = null;
                    this.familyEditing = null;
                    this.familyViewing = false;
                    document.body.classList.remove('modal-open');
                }, 300);
            },
            /** Observa la tarjeta y la tabla de familiares (si la hay) para recalcular el scroll. */
            observeFamilyScroll() {
                if (typeof ResizeObserver === 'undefined') return;
                if (!this.familyScrollObserver) {
                    this.familyScrollObserver = new ResizeObserver(() => this.measureFamilyScroll());
                    const card = this.$el?.closest?.('.card');
                    if (card) this.familyScrollObserver.observe(card);
                }
                const table = this.$refs.familyScroller?.querySelector('table') ?? null;
                if (table === this.familyObservedTable) return;
                if (this.familyObservedTable) this.familyScrollObserver.unobserve(this.familyObservedTable);
                if (table) this.familyScrollObserver.observe(table);
                this.familyObservedTable = table;
            },
            /**
             * En una tarjeta de alto fijo, la lista crece hasta su borde inferior y desde
             * ahí se desplaza, con la cabecera y «Agregar familiar» a la vista.
             */
            measureFamilyScroll() {
                const scroller = this.$refs.familyScroller;
                if (!scroller || !scroller.offsetParent) {
                    if (!scroller && this.familyScrollHeight !== null) this.familyScrollHeight = null;
                    return;
                }
                const card = this.$el.closest?.('.card');
                const minHeight = card ? parseFloat(getComputedStyle(card).minHeight) : 0;
                let height = null;
                if (minHeight) {
                    const cardFooter = Array.from(card.children).find((child) => child.classList.contains('card-footer'));
                    const gridFoot = this.$el.querySelector('.employee-family > .tp-grid__foot');
                    const bottom = card.getBoundingClientRect().top + minHeight - (cardFooter?.offsetHeight ?? 0);
                    const available = Math.max(MIN_SCROLL_HEIGHT, Math.floor(bottom - scroller.getBoundingClientRect().top - (gridFoot?.offsetHeight ?? 0)));
                    const table = scroller.querySelector('table');
                    if (table && table.offsetHeight > available) height = available;
                }
                if (height !== this.familyScrollHeight) this.familyScrollHeight = height;
            },
            /** Guarda el borrador si tiene identificación, nombre y parentesco. */
            saveFamilyMember() {
                if (this.familyViewing) return;
                this.familyDraftTouched = true;
                if (Object.values(this.familyDraftMissing).some(Boolean)) return;
                const draft = { ...this.familyDraft, identification: String(this.familyDraft.identification).trim(), fullName: String(this.familyDraft.fullName).trim() };
                this.state.familyMembers = this.familyEditing
                    ? this.state.familyMembers.map((member) => (member.uid === this.familyEditing ? draft : member))
                    : [...this.state.familyMembers, draft];
                // Uno nuevo queda al fondo: con scroll, se lleva a la vista.
                if (!this.familyEditing) {
                    this.$nextTick(() => {
                        const scroller = this.$refs.familyScroller;
                        if (scroller && this.familyScrollHeight !== null) scroller.scrollTop = scroller.scrollHeight;
                    });
                }
                this.clear('familyMembers');
                this.closeFamilyModal();
            },
            removeFamilyMember(memberUid) {
                this.state.familyMembers = this.state.familyMembers.filter((member) => member.uid !== memberUid);
                this.clear('familyMembers');
            },
            /** Al familiar le falta algún dato obligatorio (p. ej. uno cargado incompleto). */
            familyIncomplete(member) {
                return !String(member.identification ?? '').trim() || !String(member.fullName ?? '').trim() || member.kinship === '' || member.kinship === null || member.kinship === undefined;
            },
            optionLabel(list, id) {
                if (id === '' || id === null || id === undefined) return '';
                return (list ?? []).find((option) => String(option.id) === String(id))?.description ?? '';
            },

        },
    };
</script>

<template>
    <div :class="{ 'employee-extension--fill': section === 'family' }">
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
                    <label class="form-label">Correo Nómina<span v-if="isRequired('payrollEmail')" class="text-danger ms-1">*</span></label>
                    <!-- Mismo buscador que los correos de Contacto: elige uno existente o crea uno nuevo -->
                    <AutocompleteCreatableInput
                        v-if="urls.emails"
                        v-model="payrollEmailSelection"
                        :search-url="urls.emails"
                        placeholder="Buscar o crear correo"
                        label-field="description"
                        inactive-field="status"
                        inactive-value="0"
                        inactive-hint="Este correo está inactivo; se activará al guardar."
                        :suggest-value="suggestEmail"
                        new-badge-text="Nuevo"
                        :disabled="disabled"
                        :has-error="hasError('payrollEmail')"
                    >
                        <template #option-leading="{ row: option }">
                            <span class="avatar-xxs me-2 flex-shrink-0">
                                <span class="avatar-title rounded-circle fs-11" :style="avatarStyle(option.description)">{{ avatarInitial(option.description) }}</span>
                            </span>
                        </template>
                    </AutocompleteCreatableInput>
                    <!-- Sin ruta de búsqueda en la app, un campo de texto -->
                    <input v-else id="employee-payroll-email" v-model="state.payrollEmail" type="email" maxlength="150" class="form-control" placeholder="correo@empresa.com" :class="{ 'form-control--validation-error': hasError('payrollEmail') }" :disabled="disabled" @input="clear('payrollEmail')">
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
                    <RemoteAutocompleteField v-model="state[arl.field]" v-model:selected="selected[arl.field]" :url="entityUrl(arl.type)" :placeholder="`Seleccione ${arl.label}`" :disabled="disabled" :invalid="entityHasError(arl)" @change="clear(arl.field)" />
                </div>
                <div class="col-6 col-md-3" :data-form-error-anchor="`employees.${arl.date}`">
                    <label class="form-label">Fecha Afiliación<span v-if="isRequired(arl.date)" class="text-danger ms-1">*</span></label>
                    <DateField v-model="state[arl.date]" :max="today" :disabled="disabled" :invalid="hasError(arl.date)" @change="clear(arl.date)" />
                </div>
                <div class="col-6 col-md-3" data-form-error-anchor="employees.levelArl">
                    <label class="form-label">Nivel Riesgo<span v-if="isRequired('levelArl')" class="text-danger ms-1">*</span></label>
                    <Select2 v-model="state.levelArl" :options="arlLevels" value-field="id" text-field="description" placeholder="Seleccione..." :disabled="disabled" :show-validation-error="hasError('levelArl')" @change="clear('levelArl')" />
                </div>
            </div>
            <!-- Una fila por entidad, en la misma grilla que correos y documentos (grid.css). -->
            <div class="tp-grid tp-grid--flush tp-grid--flush-bottom employee-entities">
                <div class="employee-entities__scroller">
                    <table class="tp-grid__table">
                        <colgroup>
                            <col :style="{ width: '30%' }">
                            <col>
                            <col :style="{ width: '28%' }">
                        </colgroup>
                        <thead>
                            <tr>
                                <th>Subsistema</th>
                                <th>Entidad</th>
                                <th>Fecha Afiliación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="entity in otherEntities" :key="entity.key">
                                <td>
                                    <p class="fw-medium mb-0">{{ entity.label }}<span v-if="isRequired(entity.field)" class="text-danger ms-1">*</span></p>
                                    <p class="text-muted fs-12 mb-0">{{ entity.description }}</p>
                                </td>
                                <td class="is-field" :class="{ 'has-error': entityHasError(entity) }" :data-form-error-anchor="`employees.${entity.field}`">
                                    <RemoteAutocompleteField v-model="state[entity.field]" v-model:selected="selected[entity.field]" :url="entityUrl(entity.type)" :placeholder="`Seleccione ${entity.label}`" :disabled="disabled" :invalid="entityHasError(entity)" @change="clear(entity.field)" />
                                </td>
                                <td class="is-field">
                                    <DateField v-model="state[entity.date]" :max="today" :disabled="disabled" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <!-- Familiares: lista en la grilla de correos y documentos; se crean y editan en un modal -->
        <template v-else-if="section === 'family'">
            <div class="tp-grid tp-grid--flush tp-grid--flush-top tp-grid--flush-bottom employee-family" data-form-error-anchor="employees.familyMembers">
                <p v-if="hasError('familyMembers')" class="employee-family__error">
                    <i class="ri-error-warning-line me-1"></i>Cada familiar necesita identificación, nombre y parentesco.
                </p>

                <div v-if="!state.familyMembers.length" class="employee-family__empty">
                    <i class="ri-group-line" aria-hidden="true"></i>
                    <p class="mb-2">Sin familiares registrados.</p>
                    <button v-if="!disabled" type="button" class="tp-grid__foot-btn" @click="openFamilyModal()">
                        <i class="ri-add-line"></i> Agregar familiar
                    </button>
                </div>

                <div
                    v-else
                    ref="familyScroller"
                    class="tp-grid__scroller employee-family__scroller"
                    :class="{ 'is-scrolling': familyScrollHeight !== null }"
                    :style="familyScrollHeight !== null ? { maxHeight: `${familyScrollHeight}px` } : null"
                >
                    <table class="tp-grid__table">
                        <colgroup>
                            <col :style="{ width: 'calc(var(--tp-grid-gutter) + 32px)' }">
                            <col>
                            <col :style="{ width: '24%' }">
                            <col :style="{ width: '20%' }">
                            <col :style="{ width: 'calc(var(--tp-grid-gutter) + 80px)' }">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="text-center">#</th>
                                <th>Familiar</th>
                                <th>Parentesco</th>
                                <th>Teléfono</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Clic en la fila: consulta en el modal (el resto de los datos va ahí) -->
                            <tr
                                v-for="(member, index) in state.familyMembers"
                                :key="member.uid"
                                class="employee-family__row"
                                tabindex="0"
                                :title="`Ver ${member.fullName || 'familiar'}`"
                                @click="viewFamilyMember(member)"
                                @keydown.enter.self="viewFamilyMember(member)"
                            >
                                <td class="tp-grid__index">{{ index + 1 }}</td>
                                <td :class="{ 'employee-family__incomplete': familyIncomplete(member) }">
                                    <p class="fw-medium mb-0 text-truncate" :title="member.fullName">{{ member.fullName || 'Sin nombre' }}</p>
                                    <p class="text-muted fs-12 mb-0 text-truncate">{{ member.identification || 'Sin identificación' }}</p>
                                </td>
                                <td>
                                    <span v-if="optionLabel(options.kinships, member.kinship)" class="d-block text-truncate">{{ optionLabel(options.kinships, member.kinship) }}</span>
                                    <span v-else class="text-danger fs-12">Sin parentesco</span>
                                </td>
                                <td>
                                    <span v-if="member.phone">{{ member.phone }}</span>
                                    <span v-else class="text-muted">—</span>
                                </td>
                                <td class="text-center" @click.stop>
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button" class="employee-family__action" :disabled="disabled" title="Editar familiar" aria-label="Editar familiar" @click="openFamilyModal(member)">
                                            <i class="ri-pencil-line"></i>
                                        </button>
                                        <button type="button" class="tp-grid__remove employee-family__remove" :disabled="disabled" title="Quitar familiar" aria-label="Quitar familiar" @click="removeFamilyMember(member.uid)">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Con al menos un familiar; sin ninguno, la acción va en el vacío -->
                <div v-if="state.familyMembers.length" class="tp-grid__foot">
                    <button type="button" class="tp-grid__foot-btn" :disabled="disabled" @click="openFamilyModal()">
                        <i class="ri-add-line"></i> Agregar familiar
                    </button>
                </div>
            </div>

            <!-- Modal del familiar (Bootstrap, como el desprendible de Iris) -->
            <Teleport to="body">
                <template v-if="familyDraft">
                    <div :id="familyModalId" class="modal fade d-block" :class="{ show: familyModalShown }" tabindex="-1" role="dialog" aria-modal="true" :aria-labelledby="`${familyModalId}-title`" @keydown.esc="closeFamilyModal" @click.self="closeFamilyModal">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <form class="modal-content" @submit.prevent="saveFamilyMember">
                                <div class="modal-header">
                                    <h5 :id="`${familyModalId}-title`" class="modal-title">{{ familyViewing ? 'Familiar' : (familyEditing ? 'Editar familiar' : 'Agregar familiar') }}</h5>
                                    <button type="button" class="btn-close" aria-label="Cerrar" @click="closeFamilyModal"></button>
                                </div>
                                <div class="modal-body">
                                    <fieldset :disabled="familyViewing" class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label" :for="`${familyModalId}-id`">Identificación<span class="text-danger ms-1">*</span></label>
                                            <input :id="`${familyModalId}-id`" v-model="familyDraft.identification" type="text" maxlength="20" class="form-control" :class="{ 'form-control--validation-error': familyDraftTouched && familyDraftMissing.identification }" placeholder="Número">
                                        </div>
                                        <div class="col-md-8">
                                            <label class="form-label" :for="`${familyModalId}-name`">Nombre Completo<span class="text-danger ms-1">*</span></label>
                                            <input :id="`${familyModalId}-name`" v-model="familyDraft.fullName" type="text" maxlength="150" class="form-control" :class="{ 'form-control--validation-error': familyDraftTouched && familyDraftMissing.fullName }" placeholder="Nombres y apellidos">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Parentesco<span class="text-danger ms-1">*</span></label>
                                            <Select2 v-model="familyDraft.kinship" :disabled="familyViewing" :modal-id="familyModalId" :options="options.kinships ?? []" value-field="id" text-field="description" placeholder="Seleccione..." :show-validation-error="familyDraftTouched && familyDraftMissing.kinship" />
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Género</label>
                                            <Select2 v-model="familyDraft.genderId" :disabled="familyViewing" :modal-id="familyModalId" :options="options.genders ?? []" value-field="id" text-field="description" placeholder="Seleccione..." />
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Fecha Nacimiento</label>
                                            <DateField v-model="familyDraft.birthDate" :max="today" :disabled="familyViewing" />
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label" :for="`${familyModalId}-phone`">Teléfono</label>
                                            <input :id="`${familyModalId}-phone`" v-model="familyDraft.phone" type="text" inputmode="numeric" maxlength="20" class="form-control" placeholder="Solo números" @input="familyDraft.phone = String(familyDraft.phone || '').replace(/\D/g, '')">
                                        </div>
                                        <div class="col-md-8 d-flex align-items-end gap-4 pb-1">
                                            <div class="form-check form-switch mb-0" dir="ltr">
                                                <input :id="`${familyModalId}-eps`" v-model="familyDraft.isEpsBeneficiary" class="form-check-input" type="checkbox">
                                                <label class="form-check-label" :for="`${familyModalId}-eps`">Beneficiario EPS</label>
                                            </div>
                                            <div class="form-check form-switch mb-0" dir="ltr">
                                                <input :id="`${familyModalId}-ccf`" v-model="familyDraft.isCcfBeneficiary" class="form-check-input" type="checkbox">
                                                <label class="form-check-label" :for="`${familyModalId}-ccf`">Beneficiario Caja</label>
                                            </div>
                                        </div>
                                    </fieldset>
                                </div>
                                <div v-if="familyViewing" class="modal-footer">
                                    <button type="button" class="btn btn-light" @click="closeFamilyModal">Cerrar</button>
                                    <button v-if="!disabled" type="button" class="btn btn-primary" @click="editViewedFamilyMember">Editar</button>
                                </div>
                                <div v-else class="modal-footer">
                                    <button type="button" class="btn btn-light" @click="closeFamilyModal">Cancelar</button>
                                    <button type="submit" class="btn btn-primary">{{ familyEditing ? 'Guardar' : 'Agregar' }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="modal-backdrop fade" :class="{ show: familyModalShown }"></div>
                </template>
            </Teleport>
        </template>
    </div>
</template>

<style scoped>
/* Familiares ocupa todo el alto de la tarjeta: el vacío queda centrado. */
.employee-extension--fill,
.employee-family {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}

.employee-family__error {
    margin: 0;
    padding: 8px var(--tp-grid-gutter, 12px);
    border-bottom: 1px solid var(--vz-border-color);
    font-size: 0.75rem;
    color: var(--vz-danger-text-emphasis);
    background: var(--vz-danger-bg-subtle);
}

.employee-family__empty {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem;
    font-size: 0.8125rem;
    color: var(--vz-secondary-color);
}

.employee-family__empty > i {
    font-size: 1.75rem;
    line-height: 1;
    margin-bottom: 0.5rem;
}

.employee-family__row {
    cursor: pointer;
}

.employee-family__row:focus-visible {
    outline: none;
    box-shadow: inset 0 0 0 1.5px rgba(var(--vz-primary-rgb), 0.55);
}

.employee-family__incomplete {
    background-color: rgba(var(--vz-danger-rgb), 0.06);
}

/* Editar en gris; quitar en rojo (tp-grid__remove). */
.employee-family__action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.75rem;
    height: 1.75rem;
    padding: 0;
    border: 0;
    border-radius: var(--vz-border-radius, 0.25rem);
    background: transparent;
    font-size: 1rem;
    color: var(--vz-secondary-color);
    cursor: pointer;
}

.employee-family__action:hover:not(:disabled) {
    color: var(--vz-body-color);
    background-color: var(--vz-light);
}

.employee-family__remove {
    width: 1.75rem;
    height: 1.75rem;
    font-size: 1rem;
}

/* En pantallas angostas la tabla de entidades se desplaza a lo ancho (las listas
   del buscador y del calendario se abren en el body, no quedan recortadas). */
@media (max-width: 767.98px) {
    .employee-entities__scroller,
    .employee-family__scroller {
        overflow-x: auto;
    }

    .employee-entities__scroller .tp-grid__table {
        min-width: 36rem;
    }

    .employee-family__scroller .tp-grid__table {
        min-width: 44rem;
    }
}
</style>
