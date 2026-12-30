<script>
    import FormNav from './layout/FormNav.vue';
    import ThirdPartyFormHeader from './sections/ThirdPartyFormHeader.vue';
    import AttachmentsSection from './sections/AttachmentsSection.vue';
    import DetailFields from './sections/DetailFields.vue';
    import './grid.css';
    import {
        isBlank,
        vatResponsibilityLabel,
        thirdPartyAvatarInitials,
        identificationWithDv,
        thirdPartyTypeList,
        phoneWithCode,
        formatDisplayDate as formatDate,
    } from '../utils/thirdPartyDisplay.js';
    import { createThirdPartyAttachmentsState } from '../utils/thirdPartyAttachments.js';
    import { thirdPartyExtension } from '../utils/thirdPartyExtensions.js';

    const BASIC = 'basic';
    const TAX = 'tax';
    const EXTRA = 'extra';

    /** Vigencia `desde – hasta` legible. */
    const validityLabel = (from, to) => {
        const start = formatDate(from);
        const end = formatDate(to);
        if (!start && !end) return '';
        if (!end) return start ? `Desde ${start}` : '';
        return `${start || '—'} – ${end}`;
    };

    /**
     * Ficha de un tercero, con el mismo diseño que su formulario (`variant` `tabs`):
     * a la izquierda, fija, la columna del perfil (foto con su estado, nombre,
     * identificación, tipos), el menú de secciones y la firma; a la derecha, la
     * sección abierta con su título, los botones de la página (slot `actions`) y un
     * pie con Anterior / Siguiente. Todo de solo lectura.
     *
     * La página agrega sus propias secciones con `extraTabs` y los slots
     * `tab-<clave>`; `showTab(clave)` abre una pestaña ('general', 'billing',
     * 'attachments', `extension-<código>` o una de `extraTabs`).
     */
    export default {
        name: 'ThirdPartyDetail',
        components: { FormNav, ThirdPartyFormHeader, AttachmentsSection, DetailFields },
        props: {
            /** Tercero tal como lo entrega el backend (ThirdPartyDTO::toArray). */
            thirdParty: { type: Object, required: true },
            /** Correos agrupados por tipo: `[{ label, emails: [] }]`. */
            emails: { type: Array, default: () => [] },
            /**
             * Secciones propias de la página, en un grupo «Más» al final del menú:
             * `[{ key, label, icon?, description?, count? }]`. El contenido va en el
             * slot `tab-<key>`.
             */
            extraTabs: { type: Array, default: () => [] },
            /**
             * Adjuntos del tercero como los entrega el backend (foto, firma y
             * documentos). Con ellos la ficha muestra la foto y la firma en el perfil
             * y la sección Adjuntos. Null: la página maneja sus adjuntos.
             */
            attachments: { type: Array, default: null },
            /** Formularios que aplican: dan nombre a la clasificación de los documentos. */
            thirdPartyForms: { type: Array, default: () => [] },
            /**
             * Perfil tributario guardado (`GetThirdPartyTaxProfileContract`): versión
             * vigente, historial, responsabilidades, actividades, condiciones y
             * perfiles municipales. Sin él, la sección usa los datos del tercero.
             */
            taxProfile: { type: Object, default: null },
            /** Extensiones guardadas por código de formulario (p. ej. `{ employees: {...} }`): un grupo cada una. */
            extensions: { type: Object, default: () => ({}) },
        },
        data() {
            return {
                activeGroup: BASIC,
                activeSection: 'identification',
                /** Alto que cabe en pantalla desde donde empieza la ficha (px). */
                viewportHeight: null,
            };
        },
        computed: {
            t() {
                return this.thirdParty || {};
            },
            attachmentState() {
                return this.attachments ? createThirdPartyAttachmentsState(this.attachments) : null;
            },
            attachmentForms() {
                return this.thirdPartyForms
                    .filter((form) => (form.documentCategories ?? []).length)
                    .map((form) => ({ code: form.code, name: form.name, categories: form.documentCategories }));
            },
            initials() {
                return thirdPartyAvatarInitials(this.t);
            },
            /** Píldora de la foto: activo o inactivo; otro estado (incompleto), sin píldora. */
            statusFlag() {
                const status = String(this.t.status ?? '');
                if (status === '1') return true;
                if (status === '0') return false;
                return null;
            },
            types() {
                return thirdPartyTypeList(this.t.thirdPartyTypes);
            },
            identification() {
                return identificationWithDv(this.t.identificationNumber, this.t.dv);
            },
            profile() {
                return this.taxProfile ?? {};
            },
            current() {
                return this.profile.current ?? null;
            },
            /** Correos con sus categorías: una fila por correo. */
            emailRows() {
                const rows = new Map();
                this.emails.forEach((group) => {
                    (group.emails ?? []).forEach((email) => {
                        if (!rows.has(email)) rows.set(email, { email, labels: [] });
                        if (group.label && !rows.get(email).labels.includes(group.label)) rows.get(email).labels.push(group.label);
                    });
                });
                return Array.from(rows.values());
            },
            identificationFields() {
                const t = this.t;
                return [
                    { label: 'Tipo de identificación', value: t.identificationType },
                    { label: 'Número de identificación', value: this.identification },
                    { label: 'Lugar de expedición', value: t.issuanceCity },
                    { label: t.companyName ? 'Razón social' : 'Nombre', value: t.fullName },
                ];
            },
            locationFields() {
                const t = this.t;
                return [
                    { label: 'Dirección', value: t.address, col: 'col-12' },
                    { label: 'País', value: t.country },
                    { label: 'Departamento', value: t.region },
                    { label: 'Ciudad', value: t.city },
                ];
            },
            phoneFields() {
                const t = this.t;
                return [
                    { label: 'Teléfono principal', value: phoneWithCode(t.phoneCode, t.phoneNumber), col: 'col-sm-6' },
                    { label: 'Teléfono secundario', value: phoneWithCode(t.contactPhoneCode, t.contactPhoneNumber), col: 'col-sm-6' },
                ];
            },
            rutFields() {
                const t = this.t;
                const c = this.current ?? {};
                const undetermined = 'Sin determinar';
                return [
                    { label: 'Tipo persona', value: c.taxpayerType ?? t.taxpayerType ?? undetermined },
                    { label: 'Responsabilidad IVA', value: c.vatResponsibilityLabel ?? (vatResponsibilityLabel(t.vatResponsibility) || undetermined) },
                    { label: 'Tipo legislación', value: c.legislationType ?? t.legislationType ?? undetermined },
                    { label: 'Vigente desde', value: formatDate(c.validFrom) },
                    { label: 'Número formulario', value: c.rutFormNumber },
                    { label: 'Concepto formulario', value: c.rutFormConceptLabel },
                    { label: 'Fecha documento', value: formatDate(c.rutDocumentDate) },
                    { label: 'Fecha generación', value: formatDate(c.rutGeneratedAt) },
                ];
            },
            advancedFields() {
                const c = this.current ?? {};
                const undetermined = 'Sin determinar';
                return [
                    { label: 'Declarante renta', value: c.incomeTaxFilerLabel ?? undetermined },
                    { label: 'Residencia fiscal', value: [c.taxResidencyStatusLabel ?? undetermined, c.taxResidenceCountry].filter(Boolean).join(' · ') },
                    { label: 'Opción Art. 383', value: c.article383OptionLabel ?? undetermined },
                ];
            },
            responsibilities() {
                if (!this.taxProfile) {
                    return isBlank(this.t.taxRegimeType) ? [] : [{ code: '', description: this.t.taxRegimeType, validity: '' }];
                }
                return this.currentRows(this.profile.responsibilities).map((row) => ({ code: row.code ?? '', description: row.description ?? '', validity: validityLabel(row.validFrom, row.validTo) }));
            },
            activities() {
                return this.currentRows(this.profile.activities).map((row) => ({ code: row.ciiuCode, description: row.description ?? '', type: row.activityTypeLabel ?? '', start: formatDate(row.startDate) }));
            },
            qualifications() {
                return this.currentRows(this.profile.qualifications).map((row) => ({ label: row.label ?? '', basis: row.legalBasis ?? '', validity: validityLabel(row.validFrom, row.validTo) }));
            },
            municipalProfiles() {
                return this.currentRows(this.profile.municipalProfiles).map((row) => ({
                    city: row.city ?? '',
                    taxpayer: this.triLabel(row.isIcaTaxpayer),
                    agent: this.triLabel(row.isIcaWithholdingAgent),
                    self: this.triLabel(row.isIcaSelfWithholder),
                    regime: row.regimeLabel ?? '',
                }));
            },
            /** Versiones del perfil nacional, de la más reciente a la más antigua. */
            versionRows() {
                return (this.profile.versions ?? []).map((version) => ({
                    ...version,
                    period: validityLabel(version.validFrom, version.validTo) || 'Vigente',
                }));
            },
            /** Grupos de las extensiones que tienen datos y ficha registrada. */
            extensionGroups() {
                const names = Object.fromEntries((this.thirdPartyForms ?? []).map((form) => [form.code, form.name]));
                return Object.entries(this.extensions ?? {})
                    .filter(([code, data]) => data && thirdPartyExtension(code)?.detailComponent)
                    .map(([code, data]) => {
                        const extension = thirdPartyExtension(code);
                        const sections = extension.sections?.length
                            ? extension.sections.map(({ key, label, description, icon }) => ({ key, label, description, icon }))
                            : [{ key: 'data', label: names[code] ?? code, icon: 'ri-file-list-3-line' }];
                        return {
                            key: `extension-${code}`,
                            label: names[code] ?? code,
                            icon: extension.icon ?? 'ri-briefcase-4-line',
                            sections: sections.map((section) => (section.key === 'family' ? { ...section, count: (data.familyMembers ?? []).length } : section)),
                            component: extension.detailComponent,
                            data,
                        };
                    });
            },
            groups() {
                const basic = [
                    { key: 'identification', label: 'Identificación', description: 'Documento y nombre', icon: 'ri-profile-line' },
                    { key: 'location', label: 'Dirección', description: 'Ubicación y dirección', icon: 'ri-map-pin-line' },
                    { key: 'contact', label: 'Contacto', description: 'Teléfonos y correos', icon: 'ri-phone-line', count: this.emailRows.length },
                    ...(this.attachmentState
                        ? [{ key: 'attachments', label: 'Adjuntos', description: 'Documentos soporte', icon: 'ri-attachment-2', count: this.attachmentState.documents.length }]
                        : []),
                ];
                const tax = [
                    { key: 'billing', label: 'Datos RUT', description: 'Persona, IVA y formulario', icon: 'ri-government-line' },
                    { key: 'responsibilities', label: 'Responsabilidades', description: 'Códigos vigentes', icon: 'ri-file-shield-2-line', count: this.responsibilities.length },
                    { key: 'activities', label: 'Actividades', description: 'CIIU vigentes', icon: 'ri-briefcase-4-line', count: this.activities.length },
                    { key: 'advanced', label: 'Datos Avanzados', description: 'Declarante, residencia y condiciones', icon: 'ri-scales-3-line' },
                    { key: 'ica', label: 'Perfiles Municipales', description: 'ICA por municipio', icon: 'ri-building-2-line', count: this.municipalProfiles.length },
                    ...(this.versionRows.length > 1
                        ? [{ key: 'history', label: 'Historial', description: 'Versiones del perfil tributario', icon: 'ri-history-line', count: this.versionRows.length }]
                        : []),
                ];
                return [
                    { key: BASIC, label: 'Información Básica', icon: 'ri-file-user-line', sections: basic },
                    { key: TAX, label: 'Perfil Tributario', icon: 'ri-government-line', sections: tax },
                    ...this.extensionGroups,
                    ...(this.extraTabs.length
                        ? [{ key: EXTRA, label: 'Más', icon: 'ri-more-2-line', sections: this.extraTabs.map((tab) => ({ ...tab, icon: tab.icon ?? 'ri-file-list-3-line' })) }]
                        : []),
                ];
            },
            /** Todas las secciones en orden, para Anterior / Siguiente. */
            steps() {
                return this.groups.flatMap((group) => group.sections.map((section) => ({ group: group.key, section })));
            },
            stepIndex() {
                return this.steps.findIndex((step) => step.group === this.activeGroup && step.section.key === this.activeSection);
            },
            activeStep() {
                return this.steps[this.stepIndex] ?? this.steps[0];
            },
            previousStep() {
                return this.stepIndex > 0 ? this.steps[this.stepIndex - 1] : null;
            },
            nextStep() {
                return this.stepIndex >= 0 ? (this.steps[this.stepIndex + 1] ?? null) : null;
            },
        },
        watch: {
            /** Si la sección abierta deja de existir (p. ej. sin adjuntos), vuelve a la primera. */
            steps() {
                if (this.stepIndex < 0) this.open(BASIC, 'identification');
            },
        },
        mounted() {
            window.addEventListener('resize', this.measureViewportHeight);
            this.$nextTick(this.measureViewportHeight);
        },
        beforeUnmount() {
            window.removeEventListener('resize', this.measureViewportHeight);
        },
        methods: {
            /** Abre una pestaña desde la página (nombres de la ficha anterior, por compatibilidad). */
            showTab(key) {
                const target = {
                    general: [BASIC, 'identification'],
                    billing: [TAX, 'billing'],
                    attachments: [BASIC, 'attachments'],
                }[key];
                if (target) return this.open(...target);
                const group = this.groups.find((item) => item.key === key);
                if (group) return this.open(group.key, group.sections[0]?.key);
                if (this.extraTabs.some((tab) => tab.key === key)) this.open(EXTRA, key);
            },
            open(group, section) {
                if (!this.steps.some((step) => step.group === group && step.section.key === section)) return;
                this.activeGroup = group;
                this.activeSection = section;
            },
            isOpen(group, section) {
                return this.activeGroup === group && this.activeSection === section;
            },
            goToStep(step) {
                if (!step) return;
                this.open(step.group, step.section.key);
                this.$nextTick(() => {
                    const card = this.$refs.sectionCard;
                    const topbar = document.getElementById('page-topbar')?.offsetHeight ?? 0;
                    const offset = card ? card.getBoundingClientRect().top - topbar - 24 : 0;
                    if (offset >= 0) return;
                    const still = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
                    window.scrollBy({ top: offset, behavior: still ? 'auto' : 'smooth' });
                });
            },
            /** Mismo cálculo que el formulario: lo que queda de pantalla bajo el título de la página. */
            measureViewportHeight() {
                if (!this.$el?.getBoundingClientRect) return;
                const top = this.$el.getBoundingClientRect().top + window.scrollY;
                const height = Math.round(Math.max(352, window.innerHeight - top - 24));
                if (height !== this.viewportHeight) this.viewportHeight = height;
            },
            currentRows(rows) {
                return (rows ?? []).filter((row) => row.isCurrent);
            },
            triLabel(value) {
                return { yes: 'Sí', no: 'No' }[value] ?? 'Sin determinar';
            },
        },
    };
</script>

<template>
    <div class="row g-3 align-items-start mb-3 third-party-detail" :style="viewportHeight ? { '--third-party-form-height': `${viewportHeight}px` } : null">
        <!-- Columna lateral: perfil, menú de secciones y firma -->
        <div class="col-12 col-lg-auto third-party-detail__side">
            <div class="card mb-0 third-party-detail__aside">
                <ThirdPartyFormHeader
                    :attachments="attachmentState"
                    :name="t.fullName || ''"
                    empty-name="Sin nombre"
                    :initials="initials"
                    :summary="identification"
                    :status="statusFlag"
                    status-disabled
                    :types="types"
                    readonly
                    disabled
                >
                    <FormNav :groups="groups" :active-group="activeGroup" :active-section="activeSection" @select="open" />
                </ThirdPartyFormHeader>
            </div>
        </div>

        <div class="col-12 col-lg third-party-detail__content">
            <div ref="sectionCard" class="card mb-0 third-party-detail__main">
                <!-- Título de la sección abierta y botones de la página -->
                <div class="card-header d-flex flex-wrap align-items-center gap-3 third-party-detail__head">
                    <div class="flex-grow-1">
                        <h5 class="card-title mb-1">{{ activeStep.section.label }}</h5>
                        <p v-if="activeStep.section.description" class="text-muted mb-0">{{ activeStep.section.description }}</p>
                    </div>
                    <div v-if="$slots.actions" class="d-flex flex-wrap gap-2 flex-shrink-0">
                        <slot name="actions" />
                    </div>
                </div>

                <div class="card-body p-4 third-party-detail__pane">
                    <!-- Información Básica -->
                    <div v-if="isOpen('basic', 'identification')" class="third-party-detail__fill">
                        <DetailFields :fields="identificationFields" col="col-sm-6" />
                    </div>
                    <div v-if="isOpen('basic', 'location')" class="third-party-detail__fill">
                        <DetailFields :fields="locationFields" />
                    </div>
                    <div v-if="isOpen('basic', 'contact')" class="third-party-detail__fill">
                        <DetailFields :fields="phoneFields" />
                        <div class="tp-grid tp-grid--flush tp-grid--flush-bottom mt-4 third-party-detail__grid">
                            <div class="tp-grid__head">
                                <div class="tp-grid__head-txt">
                                    <h6>Correos <span class="badge bg-light text-muted ms-1">{{ emailRows.length }}</span></h6>
                                </div>
                            </div>
                            <table v-if="emailRows.length" class="tp-grid__table">
                                <colgroup>
                                    <col :style="{ width: 'calc(var(--tp-grid-gutter) + 32px)' }">
                                    <col>
                                    <col :style="{ width: '40%' }">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th class="text-center">#</th>
                                        <th>Correo electrónico</th>
                                        <th>Categorías</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, index) in emailRows" :key="row.email">
                                        <td class="tp-grid__index">{{ index + 1 }}</td>
                                        <td class="text-break fw-medium">{{ row.email }}</td>
                                        <td>
                                            <span v-for="label in row.labels" :key="label" class="badge bg-primary-subtle text-primary me-1">{{ label }}</span>
                                            <span v-if="!row.labels.length" class="text-muted">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <div v-else class="third-party-detail__empty">
                                <i class="ri-mail-line" aria-hidden="true"></i>
                                <p class="mb-0">Sin correos registrados.</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="attachmentState && isOpen('basic', 'attachments')" class="third-party-detail__fill">
                        <AttachmentsSection :model-value="attachmentState" :forms="attachmentForms" readonly flush />
                    </div>

                    <!-- Perfil Tributario -->
                    <div v-if="isOpen('tax', 'billing')" class="third-party-detail__fill">
                        <DetailFields :fields="rutFields" col="col-sm-6 col-xl-3" />
                    </div>
                    <div v-if="isOpen('tax', 'responsibilities')" class="third-party-detail__fill">
                        <div class="tp-grid tp-grid--flush tp-grid--flush-top tp-grid--flush-bottom third-party-detail__grid">
                            <table v-if="responsibilities.length" class="tp-grid__table">
                                <colgroup>
                                    <col :style="{ width: 'calc(var(--tp-grid-gutter) + 80px)' }">
                                    <col>
                                    <col :style="{ width: '32%' }">
                                </colgroup>
                                <thead>
                                    <tr><th>Código</th><th>Responsabilidad</th><th>Vigencia</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, index) in responsibilities" :key="`${row.code}-${index}`">
                                        <td class="fw-medium">{{ row.code || '—' }}</td>
                                        <td>{{ row.description || '—' }}</td>
                                        <td class="text-muted">{{ row.validity || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div v-else class="third-party-detail__empty">
                                <i class="ri-file-shield-2-line" aria-hidden="true"></i>
                                <p class="mb-0">Sin responsabilidades vigentes.</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="isOpen('tax', 'activities')" class="third-party-detail__fill">
                        <div class="tp-grid tp-grid--flush tp-grid--flush-top tp-grid--flush-bottom third-party-detail__grid">
                            <table v-if="activities.length" class="tp-grid__table">
                                <colgroup>
                                    <col :style="{ width: 'calc(var(--tp-grid-gutter) + 80px)' }">
                                    <col>
                                    <col :style="{ width: '20%' }">
                                    <col :style="{ width: '20%' }">
                                </colgroup>
                                <thead>
                                    <tr><th>CIIU</th><th>Actividad</th><th>Tipo</th><th>Desde</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, index) in activities" :key="`${row.code}-${index}`">
                                        <td class="fw-medium">{{ row.code }}</td>
                                        <td>{{ row.description || '—' }}</td>
                                        <td>{{ row.type || '—' }}</td>
                                        <td class="text-muted">{{ row.start || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div v-else class="third-party-detail__empty">
                                <i class="ri-briefcase-4-line" aria-hidden="true"></i>
                                <p class="mb-0">Sin actividades económicas vigentes.</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="isOpen('tax', 'advanced')" class="third-party-detail__fill">
                        <DetailFields :fields="advancedFields" />
                        <div class="tp-grid tp-grid--flush tp-grid--flush-bottom mt-4 third-party-detail__grid">
                            <div class="tp-grid__head">
                                <div class="tp-grid__head-txt"><h6>Condiciones especiales</h6></div>
                            </div>
                            <table v-if="qualifications.length" class="tp-grid__table">
                                <colgroup>
                                    <col>
                                    <col :style="{ width: '32%' }">
                                    <col :style="{ width: '28%' }">
                                </colgroup>
                                <thead>
                                    <tr><th>Condición</th><th>Fundamento</th><th>Vigencia</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, index) in qualifications" :key="`${row.label}-${index}`">
                                        <td class="fw-medium">{{ row.label || '—' }}</td>
                                        <td>{{ row.basis || '—' }}</td>
                                        <td class="text-muted">{{ row.validity || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div v-else class="third-party-detail__empty">
                                <i class="ri-scales-3-line" aria-hidden="true"></i>
                                <p class="mb-0">Sin condiciones especiales vigentes.</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="isOpen('tax', 'ica')" class="third-party-detail__fill">
                        <div class="tp-grid tp-grid--flush tp-grid--flush-top tp-grid--flush-bottom third-party-detail__grid">
                            <table v-if="municipalProfiles.length" class="tp-grid__table">
                                <thead>
                                    <tr><th>Municipio</th><th>Contribuyente</th><th>Retenedor</th><th>Autorretenedor</th><th>Régimen</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(row, index) in municipalProfiles" :key="`${row.city}-${index}`">
                                        <td class="fw-medium">{{ row.city || '—' }}</td>
                                        <td>{{ row.taxpayer }}</td>
                                        <td>{{ row.agent }}</td>
                                        <td>{{ row.self }}</td>
                                        <td>{{ row.regime || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <div v-else class="third-party-detail__empty">
                                <i class="ri-building-2-line" aria-hidden="true"></i>
                                <p class="mb-0">Sin perfiles municipales vigentes.</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="isOpen('tax', 'history')" class="third-party-detail__fill">
                        <div class="tp-grid tp-grid--flush tp-grid--flush-top tp-grid--flush-bottom third-party-detail__grid">
                            <table class="tp-grid__table">
                                <thead>
                                    <tr><th>Vigencia</th><th>Tipo persona</th><th>Responsabilidad IVA</th><th>Legislación</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="version in versionRows" :key="version.uuid">
                                        <td class="fw-medium">
                                            {{ version.period }}
                                            <span v-if="version.isCurrent" class="badge bg-success-subtle text-success ms-1">Vigente</span>
                                        </td>
                                        <td>{{ version.taxpayerType || 'Sin determinar' }}</td>
                                        <td>{{ version.vatResponsibilityLabel || 'Sin determinar' }}</td>
                                        <td>{{ version.legislationType || 'Sin determinar' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Extensiones (Colaborador…) -->
                    <template v-for="group in extensionGroups" :key="group.key">
                        <template v-for="section in group.sections" :key="`${group.key}-${section.key}`">
                            <div v-if="isOpen(group.key, section.key)" class="third-party-detail__fill">
                                <component :is="group.component" :extension="group.data" :section="section.key" />
                            </div>
                        </template>
                    </template>

                    <!-- Secciones propias de la página -->
                    <template v-for="tab in extraTabs" :key="tab.key">
                        <div v-if="isOpen('extra', tab.key)" class="third-party-detail__fill">
                            <slot :name="`tab-${tab.key}`" />
                        </div>
                    </template>
                </div>

                <!-- Pie: posición y paso a la sección anterior o siguiente -->
                <div class="card-footer d-flex flex-wrap align-items-center gap-2 py-2 px-4">
                    <span class="flex-grow-1 d-flex align-items-center gap-2 fs-13 text-muted">
                        <i class="ri-eye-line fs-15" aria-hidden="true"></i>Sección {{ stepIndex + 1 }} de {{ steps.length }}
                    </span>
                    <button v-if="previousStep" type="button" class="btn btn-link btn-sm text-muted text-decoration-none px-2" @click="goToStep(previousStep)">
                        <i class="ri-arrow-left-line align-bottom me-1"></i>Anterior
                    </button>
                    <button v-if="nextStep" type="button" class="btn btn-link btn-sm text-decoration-none fw-medium px-2" @click="goToStep(nextStep)">
                        Siguiente: {{ nextStep.section.label }}<i class="ri-arrow-right-line align-bottom ms-1"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Mismas medidas que el formulario (`ThirdPartyForm`, variante `tabs`). */
@media (min-width: 992px) {
    .third-party-detail__side {
        width: 18rem;
        position: sticky;
        top: calc(var(--vz-header-height, 70px) + 1.5rem);
        z-index: 4;
    }

    .third-party-detail__aside {
        height: var(--third-party-form-height, calc(100vh - var(--vz-header-height, 70px) - 3rem));
        min-height: 22rem;
    }

    .third-party-detail__main {
        min-height: max(22rem, var(--third-party-form-height, calc(100vh - var(--vz-header-height, 70px) - 3rem)));
    }
}

.third-party-detail__content {
    min-width: 0;
}

.third-party-detail__main {
    display: flex;
    flex-direction: column;
}

.third-party-detail__main > .card-body {
    flex: 1 1 auto;
}

.third-party-detail__head {
    position: sticky;
    top: var(--vz-header-height, 70px);
    z-index: 3;
    background-color: var(--vz-card-bg, var(--vz-secondary-bg));
    border-top-left-radius: inherit;
    border-top-right-radius: inherit;
}

/* Las grillas a ras usan este margen; un panel puede ocupar todo el alto. */
.third-party-detail__pane {
    --third-party-pane-padding: 1.5rem;
    display: flex;
    flex-direction: column;
}

.third-party-detail__fill {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
}

/* La grilla que cierra el panel llega hasta el pie de la tarjeta. */
.third-party-detail__grid {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}

/* Sin filas: aviso centrado en el espacio que queda, como Adjuntos. */
.third-party-detail__empty {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem;
    font-size: 0.8125rem;
    color: var(--vz-secondary-color);
}

.third-party-detail__empty > i {
    font-size: 1.75rem;
    line-height: 1;
    margin-bottom: 0.5rem;
    color: var(--vz-primary);
}

/* En pantallas angostas las tablas se desplazan a lo ancho. */
@media (max-width: 767.98px) {
    .third-party-detail__grid {
        overflow-x: auto;
    }

    .third-party-detail__grid .tp-grid__table {
        min-width: 36rem;
    }
}
</style>
