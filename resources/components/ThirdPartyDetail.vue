<script>
    import TabNav from './layout/TabNav.vue';
    import {
        isBlank,
        thirdPartyStatus,
        vatResponsibilityLabel,
        thirdPartyAvatarInitials,
        identificationWithDv,
        thirdPartyTypeList,
        phoneWithCode,
    } from '../utils/thirdPartyDisplay.js';
    import {
        createThirdPartyAttachmentsState,
        documentClassification,
        documentExpiryState,
    } from '../utils/thirdPartyAttachments.js';
    import { thirdPartyExtension } from '../utils/thirdPartyExtensions.js';

    /** Fecha `AAAA-MM-DD` como «05 mar 2026»; vacío si no hay. */
    const formatDate = (value) => {
        if (isBlank(value)) return '';
        const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
        return Number.isNaN(date.getTime())
            ? String(value)
            : date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    /** Vigencia `desde – hasta` legible. */
    const validityLabel = (from, to) => {
        const start = formatDate(from);
        const end = formatDate(to);
        if (!start && !end) return '';
        if (!end) return start ? `Desde ${start}` : '';
        return `${start || '—'} – ${end}`;
    };

    /**
     * Ficha de un tercero: encabezado con nombre, identificación, tipos de
     * tercero y estado, y una pestaña por tema.
     *
     * La página pone sus botones en el slot `actions` y agrega sus propias
     * pestañas (p. ej. Adjuntos) con `extraTabs` y los slots `tab-<clave>`.
     */
    export default {
        name: 'ThirdPartyDetail',
        components: { TabNav },
        props: {
            /** Tercero tal como lo entrega el backend (ThirdPartyDTO::toArray). */
            thirdParty: { type: Object, required: true },
            /** Correos agrupados por tipo: `[{ label, emails: [] }]`. */
            emails: { type: Array, default: () => [] },
            /**
             * Pestañas propias de la página, después de las del tercero:
             * `[{ key, label, icon?, errors?, warning?, count? }]`. El contenido va
             * en el slot `tab-<key>`.
             */
            extraTabs: { type: Array, default: () => [] },
            /**
             * Adjuntos del tercero como los entrega el backend (foto, firma y
             * documentos). Con ellos la ficha muestra la foto en el encabezado y la
             * pestaña Adjuntos. Null: la página maneja sus adjuntos.
             */
            attachments: { type: Array, default: null },
            /** Formularios que aplican: dan nombre a la clasificación de los documentos. */
            thirdPartyForms: { type: Array, default: () => [] },
            /**
             * Perfil tributario guardado (`GetThirdPartyTaxProfileContract`): versión
             * vigente, historial, responsabilidades, actividades, condiciones y
             * perfiles municipales. Sin él, la pestaña usa los datos del tercero.
             */
            taxProfile: { type: Object, default: null },
            /** Extensiones guardadas por código de formulario (p. ej. `{ employees: {...} }`): una pestaña cada una. */
            extensions: { type: Object, default: () => ({}) },
        },
        data() {
            return {
                activeTab: 'general',
            };
        },
        computed: {
            t() {
                return this.thirdParty || {};
            },
            attachmentState() {
                return this.attachments ? createThirdPartyAttachmentsState(this.attachments) : null;
            },
            avatarUrl() {
                return this.attachmentState?.avatar?.url ?? null;
            },
            attachmentForms() {
                return this.thirdPartyForms
                    .filter((form) => (form.documentCategories ?? []).length)
                    .map((form) => ({ code: form.code, name: form.name, categories: form.documentCategories }));
            },
            /** Documentos agrupados por categoría del catálogo; los sin clasificar al final. */
            documentGroups() {
                if (!this.attachmentState) return [];
                const groups = new Map();
                this.attachmentState.documents.forEach((document) => {
                    const classification = documentClassification(document, this.attachmentForms);
                    const label = classification ? classification.category : 'Sin Clasificar';
                    if (!groups.has(label)) groups.set(label, []);
                    groups.get(label).push({ ...document, typeName: classification?.type ?? null, expiry: documentExpiryState(document) });
                });
                return Array.from(groups, ([label, documents]) => ({ label, documents }))
                    .sort((a, b) => (a.label === 'Sin Clasificar') - (b.label === 'Sin Clasificar') || a.label.localeCompare(b.label, 'es'));
            },
            initials() {
                return thirdPartyAvatarInitials(this.t);
            },
            status() {
                return thirdPartyStatus(this.t.status);
            },
            types() {
                return thirdPartyTypeList(this.t.thirdPartyTypes);
            },
            identification() {
                return identificationWithDv(this.t.identificationNumber, this.t.dv);
            },
            /** Línea bajo el nombre: identificación, tipo de contribuyente y ciudad. */
            summary() {
                return [this.identification, this.t.taxpayerType, this.t.city].filter((value) => !isBlank(value)).join(' · ');
            },
            profile() {
                return this.taxProfile ?? {};
            },
            /** Pestañas de las extensiones que tienen datos y ficha registrada. */
            extensionTabs() {
                const names = Object.fromEntries((this.thirdPartyForms ?? []).map((form) => [form.code, form.name]));
                return Object.entries(this.extensions ?? {})
                    .filter(([code, data]) => data && thirdPartyExtension(code)?.detailComponent)
                    .map(([code, data]) => ({ key: `extension-${code}`, label: names[code] ?? code, data, component: thirdPartyExtension(code).detailComponent }));
            },
            current() {
                return this.profile.current ?? null;
            },
            /** Perfil tributario vigente por bloques, con los mismos rótulos del formulario. */
            taxSections() {
                const t = this.t;
                const c = this.current ?? {};
                const undetermined = 'Sin determinar';
                const currentRows = (rows) => (rows ?? []).filter((row) => row.isCurrent);
                return [
                    {
                        title: 'Datos RUT',
                        fields: [
                            { label: 'Tipo Persona', value: c.taxpayerType ?? t.taxpayerType ?? undetermined },
                            { label: 'Responsabilidad IVA', value: c.vatResponsibilityLabel ?? (vatResponsibilityLabel(t.vatResponsibility) || undetermined) },
                            { label: 'Tipo Legislación', value: c.legislationType ?? t.legislationType ?? undetermined },
                            { label: 'Vigente Desde', value: formatDate(c.validFrom) },
                            { label: 'Número Formulario', value: c.rutFormNumber },
                            { label: 'Concepto Formulario', value: c.rutFormConceptLabel },
                            { label: 'Fecha Documento', value: formatDate(c.rutDocumentDate) },
                            { label: 'Fecha Generación', value: formatDate(c.rutGeneratedAt) },
                        ],
                    },
                    {
                        title: 'Responsabilidades Vigentes',
                        fields: [{
                            label: 'Responsabilidades RUT',
                            wide: true,
                            value: this.taxProfile
                                ? currentRows(this.profile.responsibilities).map((row) => `${row.code ?? ''} ${row.description ?? ''} · ${validityLabel(row.validFrom, row.validTo)}`.trim())
                                : t.taxRegimeType,
                        }],
                    },
                    {
                        title: 'Actividades Económicas',
                        fields: [{
                            label: 'CIIU',
                            wide: true,
                            value: currentRows(this.profile.activities).map((row) => `${row.ciiuCode} ${row.description ?? ''} · ${row.activityTypeLabel}${row.startDate ? ` · desde ${formatDate(row.startDate)}` : ''}`.trim()),
                        }],
                    },
                    {
                        title: 'Datos Avanzados',
                        fields: [
                            { label: 'Declarante Renta', value: c.incomeTaxFilerLabel ?? undetermined },
                            { label: 'Residencia Fiscal', value: [c.taxResidencyStatusLabel ?? undetermined, c.taxResidenceCountry].filter(Boolean).join(' · ') },
                            { label: 'Opción Art. 383', value: c.article383OptionLabel ?? undetermined },
                            {
                                label: 'Condiciones Especiales',
                                wide: true,
                                value: currentRows(this.profile.qualifications).map((row) => [row.label, row.legalBasis, validityLabel(row.validFrom, row.validTo)].filter(Boolean).join(' · ')),
                            },
                        ],
                    },
                    {
                        title: 'Perfiles Municipales',
                        fields: [{
                            label: 'ICA',
                            wide: true,
                            value: currentRows(this.profile.municipalProfiles).map((row) => [
                                row.city,
                                `Contribuyente: ${this.triLabel(row.isIcaTaxpayer)}`,
                                `Retenedor: ${this.triLabel(row.isIcaWithholdingAgent)}`,
                                `Autorretenedor: ${this.triLabel(row.isIcaSelfWithholder)}`,
                                row.regimeLabel,
                            ].filter(Boolean).join(' · ')),
                        }],
                    },
                ];
            },
            /** Versiones del perfil nacional, de la más reciente a la más antigua. */
            versionRows() {
                return (this.profile.versions ?? []).map((version) => ({
                    ...version,
                    period: validityLabel(version.validFrom, version.validTo) || 'Vigente',
                }));
            },
            hasBillingInfo() {
                return !!this.current || this.taxSections.some((section) => section.fields.some((field) => this.lines(field.value).length));
            },
            generalSections() {
                const t = this.t;
                const emailFields = this.emails.length
                    ? this.emails.map((group) => ({ label: `Email ${group.label}`.trim(), value: group.emails }))
                    : [{ label: 'Email', value: '' }];

                return [
                    {
                        title: 'Información Básica',
                        fields: [
                            { label: 'Tipo Identificación', value: t.identificationType },
                            { label: 'Número Identificación', value: this.identification },
                            { label: 'Lugar Expedición', value: t.issuanceCity },
                            { label: t.companyName ? 'Razón Social' : 'Nombre', value: t.fullName },
                        ],
                    },
                    {
                        title: 'Dirección',
                        fields: [
                            { label: 'Dirección', value: t.address, wide: true },
                            { label: 'Ciudad', value: t.city },
                            { label: 'Departamento', value: t.region },
                            { label: 'País', value: t.country },
                        ],
                    },
                    {
                        title: 'Información Contacto',
                        fields: [
                            { label: 'Teléfono Principal', value: phoneWithCode(t.phoneCode, t.phoneNumber) },
                            { label: 'Teléfono Secundario', value: phoneWithCode(t.contactPhoneCode, t.contactPhoneNumber) },
                            ...emailFields,
                        ],
                    },
                ];
            },
            tabItems() {
                return [
                    { key: 'general', label: 'Datos Generales' },
                    { key: 'billing', label: 'Perfil Tributario' },
                    ...this.extensionTabs.map((tab) => ({ key: tab.key, label: tab.label })),
                    ...(this.attachmentState
                        ? [{ key: 'attachments', label: 'Adjuntos', count: this.attachmentState.documents.length }]
                        : []),
                    ...this.extraTabs,
                ];
            },
        },
        methods: {
            /** Abre una pestaña desde la página. */
            showTab(key) {
                if (this.tabItems.some((tab) => tab.key === key)) this.activeTab = key;
            },
            triLabel(value) {
                return { yes: 'Sí', no: 'No' }[value] ?? 'Sin determinar';
            },
            lines(value) {
                return (Array.isArray(value) ? value : [value]).filter((line) => !isBlank(line));
            },
        },
    };
</script>

<template>
    <div class="card third-party-detail">
        <!-- Encabezado -->
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="avatar-md flex-shrink-0">
                    <img v-if="avatarUrl" :src="avatarUrl" :alt="t.fullName || 'Foto'" class="rounded-circle w-100 h-100 third-party-detail__avatar">
                    <div v-else class="avatar-title rounded-circle bg-primary-subtle text-primary fs-20 fw-semibold">{{ initials }}</div>
                </div>
                <div class="flex-grow-1 third-party-detail__info">
                    <h5 class="mb-1">{{ t.fullName || 'Sin nombre' }}</h5>
                    <p v-if="summary" class="text-muted mb-2">{{ summary }}</p>
                    <div class="d-flex flex-wrap gap-1">
                        <span v-for="type in types" :key="type" class="badge bg-primary-subtle text-primary">{{ type }}</span>
                        <!-- Sin tipos: tercero base, de uso genérico -->
                        <span v-if="!types.length" class="badge bg-light text-muted">Tercero Base</span>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge" :class="status.class">{{ status.label }}</span>
                    <slot name="actions" />
                </div>
            </div>
        </div>

        <div class="card-header border-top">
            <TabNav v-model="activeTab" :tabs="tabItems" />
        </div>

        <!-- Datos Generales -->
        <div v-show="activeTab === 'general'" class="card-body" role="tabpanel">
            <template v-for="(section, index) in generalSections" :key="section.title">
                <h6 class="third-party-detail__section text-uppercase fs-11 fw-semibold text-muted" :class="index ? 'mt-4 mb-3' : 'mb-3'">{{ section.title }}</h6>
                <div class="row g-3">
                    <div v-for="field in section.fields" :key="field.label" :class="field.wide ? 'col-lg-6' : 'col-sm-6 col-lg-3'">
                        <p class="text-muted fs-12 mb-1">{{ field.label }}</p>
                        <template v-if="lines(field.value).length">
                            <p v-for="line in lines(field.value)" :key="line" class="fw-medium mb-0 text-break">{{ line }}</p>
                        </template>
                        <p v-else class="text-muted mb-0">Sin definir</p>
                    </div>
                </div>
            </template>
        </div>

        <!-- Perfil Tributario -->
        <div v-show="activeTab === 'billing'" class="card-body" role="tabpanel">
            <template v-if="hasBillingInfo">
                <template v-for="(section, index) in taxSections" :key="section.title">
                    <h6 class="third-party-detail__section text-uppercase fs-11 fw-semibold text-muted" :class="index ? 'mt-4 mb-3' : 'mb-3'">{{ section.title }}</h6>
                    <div class="row g-3">
                        <div v-for="field in section.fields" :key="field.label" :class="field.wide ? 'col-lg-6' : 'col-sm-6 col-lg-3'">
                            <p class="text-muted fs-12 mb-1">{{ field.label }}</p>
                            <template v-if="lines(field.value).length">
                                <p v-for="line in lines(field.value)" :key="line" class="fw-medium mb-0 text-break">{{ line }}</p>
                            </template>
                            <p v-else class="text-muted mb-0">Sin definir</p>
                        </div>
                    </div>
                </template>
            </template>
            <div v-else class="text-center text-muted py-4">
                <i class="ri-government-line fs-36 d-block mb-2"></i>
                Sin perfil tributario.
            </div>
            <!-- Historial de versiones del perfil nacional -->
            <template v-if="versionRows.length > 1">
                <h6 class="third-party-detail__section text-uppercase fs-11 fw-semibold text-muted mt-4 mb-3">Historial Perfil</h6>
                <div class="list-group">
                    <div v-for="version in versionRows" :key="version.uuid" class="list-group-item d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-medium me-2">{{ version.period }}</span>
                        <span class="text-muted fs-12">{{ version.taxpayerType || 'Persona sin determinar' }} · {{ version.vatResponsibilityLabel || 'IVA sin determinar' }} · {{ version.legislationType || 'Legislación sin determinar' }}</span>
                        <span v-if="version.isCurrent" class="badge bg-success-subtle text-success ms-auto">Vigente</span>
                    </div>
                </div>
            </template>
        </div>

        <!-- Extensiones (Colaborador…) -->
        <div v-for="tab in extensionTabs" v-show="activeTab === tab.key" :key="tab.key" class="card-body" role="tabpanel">
            <component :is="tab.component" :extension="tab.data" />
        </div>

        <!-- Adjuntos del tercero -->
        <div v-if="attachmentState" v-show="activeTab === 'attachments'" class="card-body" role="tabpanel">
            <template v-if="attachmentState.signature">
                <h6 class="third-party-detail__section text-uppercase fs-11 fw-semibold text-muted mb-3">Firma</h6>
                <img :src="attachmentState.signature.url" alt="Firma" class="third-party-detail__signature border mb-4">
            </template>
            <template v-for="(group, index) in documentGroups" :key="group.label">
                <h6 class="third-party-detail__section text-uppercase fs-11 fw-semibold text-muted" :class="index || attachmentState.signature ? 'mt-4 mb-3' : 'mb-3'">{{ group.label }}</h6>
                <div class="list-group">
                    <a v-for="document in group.documents" :key="document.uuid" :href="document.url" target="_blank" rel="noopener" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        <i class="ri-file-text-line fs-20 text-muted"></i>
                        <div class="flex-grow-1 min-w-0">
                            <p class="fw-medium mb-0 text-break">{{ document.typeName || document.name }}</p>
                            <p class="text-muted fs-12 mb-0 text-break">
                                {{ document.name }}<template v-if="document.expiresAt"> · Vence {{ document.expiresAt }}</template>
                            </p>
                        </div>
                        <span v-if="document.expiry === 'expired'" class="badge bg-danger-subtle text-danger">Vencido</span>
                        <span v-else-if="document.expiry === 'expiring'" class="badge bg-warning-subtle text-warning">Por vencer</span>
                        <i v-if="document.isPrivate" class="ri-lock-line text-muted" title="Privado"></i>
                    </a>
                </div>
            </template>
            <div v-if="!documentGroups.length && !attachmentState.signature" class="text-center text-muted py-4">
                <i class="ri-file-line fs-36 d-block mb-2"></i>
                Sin adjuntos.
            </div>
        </div>

        <!-- Pestañas propias de la página -->
        <div v-for="tab in extraTabs" v-show="activeTab === tab.key" :key="tab.key" class="card-body" role="tabpanel">
            <slot :name="`tab-${tab.key}`" />
        </div>
    </div>
</template>

<style scoped>
.third-party-detail__avatar {
    object-fit: cover;
}

.third-party-detail__signature {
    max-width: 16rem;
    max-height: 6rem;
    object-fit: contain;
    border-radius: var(--vz-border-radius, 0.25rem);
}

.third-party-detail__info {
    min-width: 0;
}

/* Título de sección con una línea hasta el borde, como los separadores de DOMA. */
.third-party-detail__section {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    letter-spacing: 0.06em;
}

.third-party-detail__section::after {
    content: "";
    flex: 1;
    height: 1px;
    background: var(--vz-border-color);
}
</style>
