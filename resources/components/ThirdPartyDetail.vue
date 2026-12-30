<script>
    import FormNav from './layout/FormNav.vue';
    import ThirdPartyFormHeader from './sections/ThirdPartyFormHeader.vue';
    import AttachmentsSection from './sections/AttachmentsSection.vue';
    import DetailFields from './sections/DetailFields.vue';
    import CopyButton from './sections/CopyButton.vue';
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
     * Ficha de un tercero, con el mismo marco que su formulario (`variant` `tabs`):
     * a la izquierda, fija, la columna del perfil (foto con su estado, nombre,
     * identificación, tipos), el menú y la firma. A la derecha, el grupo abierto
     * (Información Básica, Perfil Tributario, Colaborador…) con todas sus secciones
     * en bloques, una debajo de otra: el menú lleva al bloque y marca el que se ve
     * al desplazarse. Arriba los botones de la página (slot `actions`); abajo, el
     * grupo anterior y el siguiente. Todo de solo lectura.
     *
     * La página agrega sus propias secciones con `extraTabs` y los slots
     * `tab-<clave>`; `showTab(clave)` abre una pestaña ('general', 'billing',
     * 'attachments', `extension-<código>` o una de `extraTabs`).
     */
    export default {
        name: 'ThirdPartyDetail',
        components: { FormNav, ThirdPartyFormHeader, AttachmentsSection, DetailFields, CopyButton },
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
            /** Bajo el título: sus secciones o, si es una sola, su descripción. */
            groupSubtitle() {
                const sections = this.activeView?.sections ?? [];
                if (sections.length === 1) return sections[0].description ?? '';
                return sections.map((section) => section.label).join(' · ');
            },
            /** Grupo de una sola sección: sin título de bloque y a todo el alto de la tarjeta. */
            singleSection() {
                return (this.activeView?.sections ?? []).length === 1;
            },
            emailCountLabel() {
                const count = this.emailRows.length;
                if (count === 0) return 'Sin correos registrados';
                return count === 1 ? '1 correo' : `${count} correos`;
            },
            identificationFields() {
                const t = this.t;
                return [
                    { label: 'Tipo', value: t.identificationType },
                    { label: 'Número', value: this.identification, copy: true, copyLabel: 'número de identificación' },
                    { label: 'Lugar de expedición', value: t.issuanceCity },
                ];
            },
            locationFields() {
                const t = this.t;
                return [
                    { label: 'Dirección', value: t.address, wide: true, copy: true },
                    { label: 'Ciudad', value: t.city },
                    { label: 'Departamento', value: t.region },
                    { label: 'País', value: t.country },
                ];
            },
            phoneFields() {
                const t = this.t;
                return [
                    this.phoneField('Teléfono principal', t.phoneCode, t.phoneNumber),
                    this.phoneField('Teléfono secundario', t.contactPhoneCode, t.contactPhoneNumber),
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
                            : [{ key: 'data', label: names[code] ?? code }];
                        return {
                            key: `extension-${code}`,
                            label: names[code] ?? code,
                            icon: extension.icon ?? 'ri-briefcase-4-line',
                            // Familiares se ve aparte, como Adjuntos.
                            sections: sections.map((section) => (section.key === 'family' ? { ...section, count: (data.familyMembers ?? []).length, standalone: true } : section)),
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
                    // En el menú sigue en Información Básica, pero se ve aparte (`standalone`).
                    ...(this.attachmentState
                        ? [{ key: 'attachments', label: 'Adjuntos', description: 'Documentos soporte', icon: 'ri-attachment-2', count: this.attachmentState.documents.length, standalone: true }]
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
            /**
             * Lo que muestra la tarjeta, en orden: cada grupo con sus secciones juntas y,
             * aparte, cada sección `standalone` (Adjuntos).
             */
            views() {
                return this.groups.flatMap((group) => {
                    const joined = group.sections.filter((section) => !section.standalone);
                    const alone = group.sections.filter((section) => section.standalone);
                    return [
                        ...(joined.length ? [{ key: group.key, group: group.key, label: group.label, sections: joined }] : []),
                        ...alone.map((section) => ({ key: `${group.key}:${section.key}`, group: group.key, label: section.label, sections: [section] })),
                    ];
                });
            },
            viewIndex() {
                const index = this.views.findIndex((view) => view.group === this.activeGroup && view.sections.some((section) => section.key === this.activeSection));
                return Math.max(0, index);
            },
            activeView() {
                return this.views[this.viewIndex];
            },
            /** El grupo de la vista abierta (las extensiones pintan su componente). */
            activeGroupItem() {
                return this.groups.find((group) => group.key === this.activeView?.group) ?? this.groups[0];
            },
            previousView() {
                return this.views[this.viewIndex - 1] ?? null;
            },
            nextView() {
                return this.views[this.viewIndex + 1] ?? null;
            },
        },
        watch: {
            /** Si el grupo abierto deja de existir, vuelve al primero. */
            groups(groups) {
                if (!groups.some((group) => group.key === this.activeGroup)) this.open(BASIC, 'identification');
            },
        },
        created() {
            this.blockPrefix = `third-party-detail-${Math.random().toString(36).slice(2, 8)}`;
        },
        mounted() {
            window.addEventListener('resize', this.measureViewportHeight);
            window.addEventListener('scroll', this.syncActiveSection, { passive: true });
            this.$nextTick(this.measureViewportHeight);
        },
        beforeUnmount() {
            window.removeEventListener('resize', this.measureViewportHeight);
            window.removeEventListener('scroll', this.syncActiveSection);
            clearTimeout(this.scrollTimer);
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
            /**
             * Abre el grupo y lleva a la vista el bloque de la sección (la primera: el
             * comienzo de la tarjeta).
             */
            open(group, section) {
                const target = this.groups.find((item) => item.key === group);
                if (!target) return;
                const key = target.sections.some((item) => item.key === section) ? section : target.sections[0]?.key;
                this.activeGroup = group;
                this.activeSection = key;
                this.scrolling = true;
                this.$nextTick(() => {
                    const first = this.activeView?.sections[0]?.key === key;
                    const element = first ? this.$refs.sectionCard : document.getElementById(this.blockId(key));
                    const offset = element ? element.getBoundingClientRect().top - this.stickyOffset(first) : 0;
                    const still = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
                    if (!first || offset < 0) window.scrollBy({ top: offset, behavior: still ? 'auto' : 'smooth' });
                    // Mientras baja, el seguimiento del scroll no cambia la sección elegida.
                    clearTimeout(this.scrollTimer);
                    this.scrollTimer = setTimeout(() => { this.scrolling = false; }, still ? 0 : 600);
                });
            },
            goToView(view) {
                if (view) this.open(view.group, view.sections[0]?.key);
            },
            blockId(section) {
                return `${this.blockPrefix}-${section}`;
            },
            /** Alto de lo que queda fijo arriba: la barra del tema y, para un bloque, el título de la tarjeta. */
            stickyOffset(cardTop = false) {
                const topbar = document.getElementById('page-topbar')?.offsetHeight ?? 0;
                const head = cardTop ? 0 : (this.$refs.sectionHead?.offsetHeight ?? 0);
                return topbar + head + (cardTop ? 24 : 12);
            },
            /** Al desplazarse, el menú marca la sección cuyo bloque está arriba en la vista. */
            syncActiveSection() {
                if (this.scrolling) return;
                const sections = this.activeView?.sections ?? [];
                const limit = this.stickyOffset() + 24;
                let current = sections[0]?.key;
                sections.forEach((section) => {
                    const element = document.getElementById(this.blockId(section.key));
                    if (element && element.getBoundingClientRect().top <= limit) current = section.key;
                });
                // Al final de la página, el último bloque aunque no llegue arriba.
                if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) current = sections[sections.length - 1]?.key ?? current;
                if (current && current !== this.activeSection) this.activeSection = current;
            },
            /** Mismo cálculo que el formulario: lo que queda de pantalla bajo el título de la página. */
            measureViewportHeight() {
                if (!this.$el?.getBoundingClientRect) return;
                const top = this.$el.getBoundingClientRect().top + window.scrollY;
                const height = Math.round(Math.max(352, window.innerHeight - top - 24));
                if (height !== this.viewportHeight) this.viewportHeight = height;
            },
            /** Teléfono con indicativo: se abre con tel: y se copia sin espacios. */
            phoneField(label, code, number) {
                const value = phoneWithCode(code, number);
                const dial = value.replace(/\s+/g, '');
                return { label, value, href: value ? `tel:${dial}` : null, copy: value ? dial : false, copyLabel: 'teléfono' };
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
                <!-- Grupo abierto y botones de la página -->
                <div ref="sectionHead" class="card-header d-flex flex-wrap align-items-center gap-3 third-party-detail__head">
                    <div class="flex-grow-1">
                        <h5 class="card-title mb-1">{{ activeView.label }}</h5>
                        <p class="text-muted mb-0">{{ groupSubtitle }}</p>
                    </div>
                    <div v-if="$slots.actions" class="d-flex flex-wrap gap-2 flex-shrink-0">
                        <slot name="actions" />
                    </div>
                </div>

                <!-- Todas las secciones del grupo, una debajo de otra -->
                <div class="card-body p-0">
                    <section
                        v-for="section in activeView.sections"
                        :id="blockId(section.key)"
                        :key="`${activeGroup}-${section.key}`"
                        class="third-party-detail__block"
                        :class="{ 'third-party-detail__block--single': singleSection }"
                        :aria-labelledby="`${blockId(section.key)}-title`"
                    >
                        <h6 :id="`${blockId(section.key)}-title`" class="third-party-detail__block-title" :class="{ 'visually-hidden': singleSection }">
                            <i :class="section.icon || 'ri-file-list-3-line'" class="third-party-detail__block-icon" aria-hidden="true"></i>{{ section.label }}
                            <span v-if="section.count" class="badge bg-light text-muted ms-1">{{ section.count }}</span>
                        </h6>
                        <div class="third-party-detail__block-body">

                        <!-- Información Básica -->
                        <template v-if="activeGroup === 'basic' && section.key !== 'attachments'">
                            <DetailFields v-if="section.key === 'identification'" :fields="identificationFields" />
                            <DetailFields v-else-if="section.key === 'location'" :fields="locationFields" />
                            <template v-else-if="section.key === 'contact'">
                                <DetailFields :fields="phoneFields" />
                                <!-- La misma grilla del formulario (ThirdPartyEmailsField), sin acciones;
                                     dentro del bloque de Contacto, alineada con los teléfonos -->
                                <div class="tp-grid mt-4 third-party-detail__grid">
                                    <div class="tp-grid__head">
                                        <div class="tp-grid__head-txt">
                                            <h6>Correos electrónicos</h6>
                                            <p>{{ emailCountLabel }}</p>
                                        </div>
                                    </div>
                                    <table v-if="emailRows.length" class="tp-grid__table">
                                        <colgroup>
                                            <col :style="{ width: '48px' }">
                                            <col>
                                            <col :style="{ width: '38%' }">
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
                                                <td>
                                                    <span class="d-inline-flex align-items-center gap-1 mw-100">
                                                        <a :href="`mailto:${row.email}`" class="fw-medium text-break text-decoration-none">{{ row.email }}</a>
                                                        <CopyButton :value="row.email" label="correo" />
                                                    </span>
                                                </td>
                                                <td>
                                                    <span v-for="label in row.labels" :key="label" class="badge bg-primary-subtle text-primary me-1">{{ label }}</span>
                                                    <span v-if="!row.labels.length" class="text-muted">—</span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <p v-else class="third-party-detail__empty"><i class="ri-mail-line me-1" aria-hidden="true"></i>Sin correos registrados.</p>
                                </div>
                            </template>
                        </template>

                        <!-- Adjuntos: la lista del formulario, de solo lectura y con descarga -->
                        <AttachmentsSection
                            v-else-if="activeGroup === 'basic' && section.key === 'attachments' && attachmentState"
                            :model-value="attachmentState"
                            :forms="attachmentForms"
                            readonly
                            downloadable
                            flush
                        />

                        <!-- Perfil Tributario -->
                        <template v-else-if="activeGroup === 'tax'">
                            <DetailFields v-if="section.key === 'billing'" :fields="rutFields" />
                            <div v-else-if="section.key === 'responsibilities'" class="tp-grid third-party-detail__grid">
                                <table v-if="responsibilities.length" class="tp-grid__table">
                                    <colgroup>
                                        <col :style="{ width: '96px' }">
                                        <col>
                                        <col :style="{ width: '32%' }">
                                    </colgroup>
                                    <thead>
                                        <tr><th>Código</th><th>Responsabilidad</th><th>Vigencia</th></tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(row, index) in responsibilities" :key="`${row.code}-${index}`">
                                            <td><span v-if="row.code" class="badge bg-light text-body fs-12">{{ row.code }}</span><span v-else class="text-muted">—</span></td>
                                            <td class="fw-medium">{{ row.description || '—' }}</td>
                                            <td class="text-muted">{{ row.validity || '—' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <p v-else class="third-party-detail__empty"><i class="ri-file-shield-2-line me-1" aria-hidden="true"></i>Sin responsabilidades vigentes.</p>
                            </div>
                            <div v-else-if="section.key === 'activities'" class="tp-grid third-party-detail__grid">
                                <table v-if="activities.length" class="tp-grid__table">
                                    <colgroup>
                                        <col :style="{ width: '96px' }">
                                        <col>
                                        <col :style="{ width: '20%' }">
                                        <col :style="{ width: '20%' }">
                                    </colgroup>
                                    <thead>
                                        <tr><th>CIIU</th><th>Actividad</th><th>Tipo</th><th>Desde</th></tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(row, index) in activities" :key="`${row.code}-${index}`">
                                            <td><span class="badge bg-light text-body fs-12">{{ row.code }}</span></td>
                                            <td class="fw-medium">{{ row.description || '—' }}</td>
                                            <td>{{ row.type || '—' }}</td>
                                            <td class="text-muted">{{ row.start || '—' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <p v-else class="third-party-detail__empty"><i class="ri-briefcase-4-line me-1" aria-hidden="true"></i>Sin actividades económicas vigentes.</p>
                            </div>
                            <template v-else-if="section.key === 'advanced'">
                                <DetailFields :fields="advancedFields" />
                                <p class="third-party-detail__label mt-4">Condiciones especiales</p>
                                <div class="tp-grid third-party-detail__grid">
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
                                    <p v-else class="third-party-detail__empty"><i class="ri-scales-3-line me-1" aria-hidden="true"></i>Sin condiciones especiales vigentes.</p>
                                </div>
                            </template>
                            <div v-else-if="section.key === 'ica'" class="tp-grid third-party-detail__grid">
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
                                <p v-else class="third-party-detail__empty"><i class="ri-building-2-line me-1" aria-hidden="true"></i>Sin perfiles municipales vigentes.</p>
                            </div>
                            <div v-else-if="section.key === 'history'" class="tp-grid third-party-detail__grid">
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
                        </template>

                        <!-- Secciones propias de la página -->
                        <slot v-else-if="activeGroup === 'extra'" :name="`tab-${section.key}`" />

                        <!-- Extensiones (Colaborador…) -->
                        <component :is="activeGroupItem.component" v-else-if="activeGroupItem.component" :extension="activeGroupItem.data" :section="section.key" />
                        </div>
                    </section>
                </div>

                <!-- Pie: paso al grupo anterior o siguiente -->
                <div class="card-footer d-flex flex-wrap align-items-center gap-2 py-2 px-4">
                    <span class="flex-grow-1 d-flex align-items-center gap-2 fs-13 text-muted">
                        <i class="ri-eye-line fs-15" aria-hidden="true"></i>{{ viewIndex + 1 }} de {{ views.length }} · Solo lectura
                    </span>
                    <button v-if="previousView" type="button" class="btn btn-link btn-sm text-muted text-decoration-none px-2" @click="goToView(previousView)">
                        <i class="ri-arrow-left-line align-bottom me-1"></i>{{ previousView.label }}
                    </button>
                    <button v-if="nextView" type="button" class="btn btn-link btn-sm text-decoration-none fw-medium px-2" @click="goToView(nextView)">
                        Siguiente: {{ nextView.label }}<i class="ri-arrow-right-line align-bottom ms-1"></i>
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
    display: flex;
    flex-direction: column;
}

.third-party-detail__head {
    position: sticky;
    top: var(--vz-header-height, 70px);
    z-index: 3;
    background-color: var(--vz-card-bg, var(--vz-secondary-bg));
    border-top-left-radius: inherit;
    border-top-right-radius: inherit;
}

/* Un bloque por sección: el título con su ícono y una línea punteada que sigue
   hasta el borde, en la misma fila; debajo, sus datos. Los bloques se separan
   solo con espacio. */
.third-party-detail__block {
    /* Las grillas a ras (`tp-grid--flush`) llegan a los lados de la tarjeta. */
    --third-party-pane-padding: 1.5rem;
    padding: 1.5rem 1.5rem 0.5rem;
}

.third-party-detail__block:last-child {
    padding-bottom: 1.5rem;
}

.third-party-detail__block + .third-party-detail__block {
    padding-top: 2.5rem;
}

.third-party-detail__block-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0 0 1rem;
    font-size: 0.9375rem;
    font-weight: 600;
    line-height: 1.5;
    color: var(--vz-heading-color, var(--vz-body-color));
}

.third-party-detail__block-title::after {
    content: "";
    flex: 1;
    margin-left: 0.5rem;
    border-top: 1px dashed var(--vz-border-color);
}

.third-party-detail__block-icon {
    flex: none;
    color: var(--vz-primary);
    font-size: 1.125rem;
    font-weight: 400;
    line-height: 1;
}

.third-party-detail__block-body {
    min-width: 0;
}

/* Grupo de una sola sección (Adjuntos): sin título y a todo el alto, como en el formulario. */
.third-party-detail__block--single,
.third-party-detail__block--single .third-party-detail__block-body {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}

/* Rótulo sobre una tabla del bloque (Correos, Condiciones especiales), como el de un campo. */
.third-party-detail__label {
    margin-bottom: 0.5rem;
    font-size: 0.8125rem;
    color: var(--vz-secondary-color);
}

.third-party-detail__empty {
    margin: 0;
    padding: 1.25rem 1rem;
    text-align: center;
    font-size: 0.8125rem;
    color: var(--vz-secondary-color);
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
