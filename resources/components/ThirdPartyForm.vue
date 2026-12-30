<script>
    import Select2 from './fields/Select2.vue';
    import InputDialingCodes from './fields/InputDialingCodes.vue';
    import AddressModal from './fields/AddressModal.vue';
    import IdentificationNumberInput from './fields/IdentificationNumberInput.vue';
    import FormNav from './layout/FormNav.vue';
    import TaxRutSection from './sections/TaxRutSection.vue';
    import TaxResponsibilitiesSection from './sections/TaxResponsibilitiesSection.vue';
    import TaxActivitiesSection from './sections/TaxActivitiesSection.vue';
    import TaxAdvancedSection from './sections/TaxAdvancedSection.vue';
    import MunicipalIcaSection from './sections/MunicipalIcaSection.vue';
    import AttachmentsSection from './sections/AttachmentsSection.vue';
    import ThirdPartyFormHeader from './sections/ThirdPartyFormHeader.vue';
    import ThirdPartyTypesPicker from './sections/ThirdPartyTypesPicker.vue';
    import { useAlert } from '../composables/useSweetAlert.js';
    import {
        isColombiaCountry,
        usesOpenFullName,
        isNitIdentificationType,
        isCitizenIdIdentificationType,
        allowsAlphanumericIdentificationNumber,
        sanitizeIdentificationNumber,
        IDENTIFICATION_NUMBER_MAX_LENGTH,
        shouldRequireIssuanceCity as resolveRequireIssuanceCity,
    } from '../utils/thirdPartyIdentification.js';
    import {
        resolveThirdPartyRequirements,
        toThirdPartyTypeIdArray,
        selectedTypesHaveForm,
        THIRD_PARTY_FORMS,
    } from '../utils/thirdPartyTypeRequirements.js';
    import { ensureTaxProfile, currentResponsibilityIds, emptyTaxProfileOptions } from '../utils/thirdPartyTaxProfile.js';
    import { thirdPartyExtension, ensureThirdPartyExtensionStates, collectThirdPartyExtensionErrors } from '../utils/thirdPartyExtensions.js';
    import { collectThirdPartyRequiredFieldErrors, collectThirdPartyFormatFieldErrors } from '../utils/thirdPartyFormValidation.js';
    import { attachmentFormsFor, pendingAttachmentsIssue } from '../utils/thirdPartyAttachments.js';
    import { identificationWithDv, naturalPersonInitials } from '../utils/thirdPartyDisplay.js';

    const { showConfirm } = useAlert();

    /** Pestaña de la información básica del tercero: la primera, siempre habilitada. */
    const BASIC_TAB = 'basic';

    /** Pestaña del perfil tributario: solo si algún tipo elegido lo tiene asociado. */
    const TAX_TAB = 'taxProfile';

    /**
     * Secciones de Información Básica y de Perfil Tributario, en orden, con los
     * campos de cada una. La clave del campo es la misma del objeto de errores:
     * así cada sección sabe si tiene errores o pendientes y, al validar, se abre
     * la primera que tenga errores.
     */
    const SECTION_FIELDS = {
        identification: ['identificationTypeId', 'identificationNumber', 'dv', 'issuanceCityId', 'firstName', 'firstLastName', 'companyName', 'fullName', 'status'],
        location: ['countryId', 'regionId', 'cityId', 'address'],
        contact: ['phoneNumber', 'contactPhoneNumber', 'emails'],
        billing: ['taxpayerTypeId', 'vatResponsibility', 'legislationTypeId', 'taxProfile.effectiveDate', 'taxProfile'],
        responsibilities: ['taxRegimeTypeId'],
        activities: ['taxProfile.activities'],
        advanced: ['taxProfile.advanced'],
        ica: [],
    };

    /** Campos del perfil tributario que se restauran al cerrar su pestaña. */
    const TAX_FORM_FIELDS = ['taxpayerTypeId', 'vatResponsibility', 'legislationTypeId', 'taxRegimeTypeId', 'taxProfile'];

    /** Pendientes del perfil tributario: los de sus secciones. */
    const TAX_ERROR_FIELDS = [...SECTION_FIELDS.billing, ...SECTION_FIELDS.responsibilities, ...SECTION_FIELDS.activities, ...SECTION_FIELDS.advanced];

    /** Suma los errores (`errors`) o los pendientes (`pending`) de una lista de secciones o pestañas. */
    const sumMarks = (items, key) => items.reduce((total, item) => total + (Number(item[key]) || 0), 0);

    /** Copia los campos del perfil tributario del formulario, sin reactividad. */
    const snapshotTaxFields = (form) => JSON.parse(JSON.stringify(
        Object.fromEntries(TAX_FORM_FIELDS.filter((field) => field in (form ?? {})).map((field) => [field, form[field]])),
    ));

    /** «A», «A y B», «A, B y C». */
    const joinNames = (names) => (names.length > 1 ? `${names.slice(0, -1).join(', ')} y ${names.at(-1)}` : (names[0] ?? ''));

    /**
     * Formulario de tercero (reutilizable por Create/Edit y Empresa).
     *
     * `tabs` (por defecto): dos columnas. A la izquierda, fija al desplazarse, la
     * tarjeta del perfil (`ThirdPartyFormHeader`: foto, nombre, identificación,
     * tipos y firma, que se editan ahí) con el menú (`FormNav`): un grupo por
     * pestaña y sus secciones debajo. A la derecha, la tarjeta de la sección
     * abierta: su título, los campos y un pie con lo que falta en ella y los
     * botones Anterior / Siguiente, que recorren todas las secciones en orden.
     * Los botones de la página (Cancelar, Guardar) van en el slot `actions`, a la
     * derecha del título, que queda fijo arriba al desplazarse.
     *  - Información Básica: los datos del tercero (Identificación, Dirección y
     *    Contacto) y las secciones de la página (`extraSections`, slots
     *    `section-<clave>`), p. ej. Adjuntos.
     *  - Perfil Tributario: el perfil compartido (Datos Tributarios,
     *    Responsabilidades e ICA Municipal). Aparece solo si algún tipo elegido
     *    tiene asociado ese formulario (`forms` del tipo).
     *  - Una pestaña por formulario de extensión que pidan los tipos elegidos y
     *    que aplique a la empresa (`thirdPartyForms`, kind `extension`), p. ej.
     *    Colaborador. Su contenido lo pinta el paquete (registro de extensiones).
     * Todo lo dice el catálogo: qué formularios aplican, cuáles pide cada tipo
     * y qué campos exigen. Nada fijo en el código.
     * Los tipos tercero se marcan en el encabezado (`ThirdPartyTypesPicker`): una
     * etiqueta por tipo, con su X para quitarlo, y «+ Tipo», que lista todos los
     * de la empresa y las pestañas que abre cada uno. Marcar un tipo abre sus
     * pestañas; quitarlo cierra las que ningún otro tipo pide y descarta lo
     * diligenciado en ellas (con confirmación). Sin tipos es un tercero base, de
     * uso genérico: solo Información Básica. Sin `editableTypes` (el módulo de
     * una app hija) el tipo es fijo y el encabezado solo lo muestra.
     *
     * `sheet`: secciones en filas, sin tarjeta, como la hoja de Empresa.
     *
     * Los adjuntos, los correos y la validación al guardar son de la página.
     */
    export default {
        name: 'ThirdPartyForm',
        components: {
            Select2,
            InputDialingCodes,
            AddressModal,
            FormNav,
            TaxRutSection,
            TaxResponsibilitiesSection,
            TaxActivitiesSection,
            TaxAdvancedSection,
            MunicipalIcaSection,
            AttachmentsSection,
            IdentificationNumberInput,
            ThirdPartyFormHeader,
            ThirdPartyTypesPicker,
        },
        emits: ['update:modelValue', 'update:attachments', 'clear-error', 'extensions-change', 'select-existing', 'clear-existing'],
        props: {
            modelValue: { type: Object, required: true },
            thirdPartyTypes: { type: Array, required: true },
            countries: { type: Array, required: true },
            regions: { type: Array, required: true },
            cities: { type: Array, required: true },
            identificationTypes: { type: Array, required: true },
            taxpayerTypes: { type: Array, required: true },
            taxRegimeTypes: { type: Array, required: true },
            legislationTypes: { type: Array, required: true },
            canEditIdentificationData: { type: Boolean, default: true },
            errors: { type: Object, default: () => ({}) },
            identificationNumberExists: { type: Boolean, default: false },
            /** Bloquea todo el formulario (validación / guardado en curso). */
            formLocked: { type: Boolean, default: false },
            /** Muestra el switch de estado (no aplica en modo empresa). */
            showStatus: { type: Boolean, default: true },
            /**
             * `tabs`: una tarjeta con pestañas y un submenú de secciones (Terceros).
             * `sheet`: cada sección en una fila, título a la izquierda y campos
             * a la derecha, igual que la hoja de lectura de Empresa.
             */
            variant: {
                type: String,
                default: 'tabs',
                validator: (value) => ['tabs', 'sheet'].includes(value),
            },
            /** Texto bajo el título de cada sección en `sheet`: `{ identification, location, contact, billing }`. */
            sectionHints: { type: Object, default: () => ({}) },
            /**
             * Secciones propias de la página en Información Básica, después de
             * las del tercero (solo en `tabs`):
             * `[{ key, label, description?, icon?, errors?, warning?, count? }]`. El contenido va
             * en el slot `section-<key>`.
             */
            extraSections: { type: Array, default: () => [] },
            /**
             * Formularios de terceros que aplican a la empresa, del catálogo:
             * `[{ code, name, kind, sortOrder, fields, documentCategories }]`.
             * Deciden las pestañas y la obligatoriedad junto con `forms` y
             * `requiredFields` de cada tipo.
             */
            thirdPartyForms: { type: Array, default: () => [] },
            /**
             * Los tipos se marcan y se quitan en el encabezado (solo en `tabs`).
             * Suite: sí; el módulo de una app hija: no, su tipo es fijo.
             */
            editableTypes: { type: Boolean, default: true },
            /**
             * Adjuntos del tercero (`v-model:attachments`), del util
             * `createThirdPartyAttachmentsState`: foto y firma en el encabezado y
             * la sección Adjuntos con los documentos clasificados por el catálogo.
             * Sin este prop (null) el formulario no maneja adjuntos.
             */
            attachments: { type: Object, default: null },
            /**
             * Documentos que acepta la app: extensiones (`.pdf,.docx`), peso máximo y el
             * texto que los explica. Sin ellos, los valores por defecto de AttachmentsSection.
             */
            attachmentAccept: { type: String, default: null },
            attachmentMaxSizeMb: { type: Number, default: null },
            attachmentHint: { type: String, default: null },
            /** Nombre del perfil mientras no se ha escrito ninguno (p. ej. «Nuevo colaborador»). */
            newRecordLabel: { type: String, default: 'Nuevo tercero' },
            /**
             * Opciones del perfil tributario que entrega el backend
             * (`ListTaxProfileOptionsContract`): tres estados, residencia, IVA,
             * concepto RUT, clases de actividad, condiciones, regímenes ICA e
             * incompatibilidades entre responsabilidades.
             */
            taxProfileOptions: { type: Object, default: () => ({}) },
            /** El usuario edita la Configuración Avanzada (acción `advancedTaxProfile`); si no, la ve en solo lectura. */
            canEditAdvancedTaxProfile: { type: Boolean, default: false },
            /** Ruta de búsqueda CIIU de la app (`?search=`). */
            ciiuSearchUrl: { type: String, default: null },
            /** Ruta de los indicativos telefónicos de la app. */
            dialingCodesUrl: { type: String, default: '/dialing-codes' },
            /** Opciones de cada extensión por código de formulario (p. ej. `{ employees: { genders, … } }`). */
            extensionOptions: { type: Object, default: () => ({}) },
            /** Rutas de búsqueda de cada extensión por código (p. ej. `{ employees: { costCenters, entities } }`). */
            extensionUrls: { type: Object, default: () => ({}) },
            /** Datos guardados de cada extensión por código, para crear su estado al abrir la pestaña. */
            extensionStates: { type: Object, default: () => ({}) },
            /**
             * Lo que el tercero ya tiene y es informativo. Grupos de campos con dato
             * (`ThirdPartySharedFieldsPolicy`) y, al crear sobre un tercero que ya
             * existe, también `types` (sus tipos no se quitan), `attachments` (sus
             * adjuntos guardados no se quitan) y `extensions.<código>` (pestañas de
             * extensión con datos). Siempre se puede agregar lo que falta.
             */
            lockedFields: { type: Array, default: () => [] },
            /** Con el permiso de editar del módulo, «Editar» habilita los bloqueados. */
            canUnlockFields: { type: Boolean, default: false },
            /**
             * Ruta de sugerencias para el número de identificación (al crear): lista
             * los terceros que ya existen y elegir uno emite `select-existing`.
             */
            identificationSuggestionsUrl: { type: String, default: '' },
            /** Rótulo de una sugerencia que ya está en el módulo (no se puede elegir). */
            suggestionInModuleLabel: { type: String, default: 'Ya está en el módulo' },
            /**
             * Tercero existente que se está completando desde Crear (`{ fullName }`).
             * «Quitar» emite `clear-existing` para volver a un tercero nuevo.
             */
            selectedThirdParty: { type: Object, default: null },
            /**
             * Tercero que ya tiene el número digitado (`{ uuid, fullName, inModule? }`), del
             * validar identificación de la página. Se avisa con «Usar Tercero», que
             * emite `select-existing`; si ya está en el módulo, solo se avisa.
             */
            matchedThirdParty: { type: Object, default: null },
        },
        data() {
            return {
                /** Alto del formulario en `tabs` (px): lo que queda de pantalla desde donde empieza. */
                viewportHeight: null,
                activeTab: BASIC_TAB,
                /** El usuario pidió editar lo que el tercero ya tiene. */
                fieldsUnlocked: false,
                /** Tipos con los que llegó el tercero: con `types` bloqueado no se quitan. */
                initialTypeIds: toThirdPartyTypeIdArray(this.modelValue?.thirdPartyTypesId).map(String),
                taxTab: TAX_TAB,
                /** Sección abierta en cada pestaña: `{ pestaña: sección }`. */
                activeSections: {},
                selectDisabled: true,
                filteredCities: [],
                showCities: true,
                showAddressModal: false,
                /**
                 * Perfil tributario como se abrió el formulario (vacío al crear, el
                 * guardado al editar): se restaura al cerrar su pestaña.
                 */
                taxSnapshot: {},
            };
        },
        computed: {
            form: {
                get() { return this.modelValue; },
                set(value) { this.$emit('update:modelValue', value); },
            },
            isSheet() {
                return this.variant === 'sheet';
            },
            isTabs() {
                return !this.isSheet;
            },
            /**
             * Lo que falta o no cuadra y aún no se ha validado, en vivo: obligatorios
             * vacíos (los del catálogo y los derivados) y el DV. `{ campo: true }`.
             */
            pendingFields() {
                if (!this.isTabs) return {};
                return {
                    ...collectThirdPartyExtensionErrors(this.form, this.activeExtensionCodes, this.requirements),
                    ...collectThirdPartyRequiredFieldErrors(this.form, {
                        identificationTypes: this.identificationTypes,
                        countries: this.countries,
                        thirdPartyTypes: this.thirdPartyTypes,
                        thirdPartyForms: this.thirdPartyForms,
                    }),
                    ...collectThirdPartyFormatFieldErrors(this.form, this.identificationTypes),
                };
            },
            /**
             * Obligatorios que aplican hoy: los pendientes de una copia del formulario
             * con todo vacío salvo lo que decide qué se exige (tipo de identificación,
             * país y tipos de tercero). Así el total sigue las mismas reglas que las
             * marcas del menú.
             */
            requiredFieldKeys() {
                if (!this.isTabs) return [];
                const keep = new Set(['identificationTypeId', 'countryId', 'thirdPartyTypesId']);
                const blank = (value) => {
                    if (Array.isArray(value)) return [];
                    if (value && typeof value === 'object') return Object.fromEntries(Object.entries(value).map(([key, item]) => [key, blank(item)]));
                    return typeof value === 'boolean' ? value : '';
                };
                const empty = Object.fromEntries(Object.entries(this.form).map(([key, value]) => [key, keep.has(key) ? value : blank(value)]));
                return Object.keys({
                    ...collectThirdPartyExtensionErrors(empty, this.activeExtensionCodes, this.requirements),
                    ...collectThirdPartyRequiredFieldErrors(empty, {
                        identificationTypes: this.identificationTypes,
                        countries: this.countries,
                        thirdPartyTypes: this.thirdPartyTypes,
                        thirdPartyForms: this.thirdPartyForms,
                    }),
                });
            },
            /** Todos los obligatorios llenos (o el formulario no exige ninguno). */
            isComplete() {
                return !this.completion || this.completion.missing === 0;
            },
            /** Avance del formulario: porcentaje de obligatorios bien llenos. */
            completion() {
                const keys = this.requiredFieldKeys;
                if (!keys.length) return null;
                const missing = keys.filter((key) => this.pendingFields[key] || this.errors[key]).length;
                const percent = Math.round(((keys.length - missing) / keys.length) * 100);
                const title = missing
                    ? `${missing} de ${keys.length} campos obligatorios por llenar`
                    : 'Todos los campos obligatorios están llenos';
                return { percent, missing, total: keys.length, title };
            },
            /**
             * Marcas por sección: `errors`, campos que la validación rechazó (rojo), y
             * `pending`, campos pendientes que aún no se han validado (amarillo).
             */
            marksBySection() {
                const errors = {};
                const pending = {};
                Object.entries(SECTION_FIELDS).forEach(([section, fields]) => {
                    errors[section] = fields.filter((field) => !!this.errors[field]).length;
                    pending[section] = fields.filter((field) => !this.errors[field] && !!this.pendingFields[field]).length;
                });
                // El número ya es de otro tercero: pendiente mientras se ofrece usarlo.
                if (this.identificationNumberExists && !this.errors.identificationNumber) {
                    if (this.matchedThirdParty) pending.identification += 1;
                    else errors.identification += 1;
                }
                return { errors, pending };
            },
            /** Tipos de tercero elegidos, como texto para comparar ids de cualquier tipo. */
            selectedTypeIds() {
                return toThirdPartyTypeIdArray(this.form.thirdPartyTypesId).map(String);
            },
            /** Los tipos se editan en el encabezado: `tabs` con tipos editables. */
            showTypesPicker() {
                return this.isTabs && this.editableTypes;
            },
            /**
             * Secciones de Información Básica. Van siempre, con o sin tipos: un
             * tercero sin tipos es un tercero base. Los tipos deciden qué es
             * obligatorio y qué otras pestañas se abren.
             */
            basicSections() {
                const { errors, pending } = this.marksBySection;
                return [
                    { key: 'identification', label: 'Identificación', description: 'Documento y nombre', icon: 'ri-profile-line', required: true, errors: errors.identification, pending: pending.identification },
                    { key: 'location', label: 'Dirección', description: 'Ubicación y dirección', icon: 'ri-map-pin-line', required: this.requirements.countryId || this.requirements.address || this.isColombia, errors: errors.location, pending: pending.location },
                    { key: 'contact', label: 'Contacto', description: 'Teléfonos y correos', icon: 'ri-phone-line', required: this.requirements.phoneNumber || this.requirements.emails, errors: errors.contact, pending: pending.contact },
                    ...(this.hasAttachments
                        ? [{ key: 'attachments', label: 'Adjuntos', description: 'Documentos soporte', icon: 'ri-attachment-2', count: this.attachments.documents.length }]
                        : []),
                    ...this.extraSections.map((section) => ({ ...section, disabled: !!section.disabled })),
                ];
            },
            /** Nombre del encabezado: el que se va diligenciando según el tipo de identificación. */
            headerName() {
                if (this.showLegalPersonCompanyField) return this.form.companyName || '';
                if (this.showNaturalPersonNameFields) {
                    return [this.form.firstName, this.form.otherName, this.form.firstLastName, this.form.secondLastName].filter(Boolean).join(' ');
                }
                return this.form.fullName || '';
            },
            /**
             * Iniciales del avatar: la persona natural, las de su primer nombre y su
             * primer apellido (siempre obligatorios); la razón social y el nombre
             * libre, las de sus dos primeras palabras (null).
             */
            headerInitials() {
                return this.showNaturalPersonNameFields
                    ? naturalPersonInitials(this.form.firstName, this.form.firstLastName)
                    : null;
            },
            /** Línea bajo el nombre del encabezado: tipo y número de identificación. */
            headerSummary() {
                return identificationWithDv(this.form.identificationNumber, this.showDvField ? this.form.dv : '');
            },
            /** Tipos marcados, para el encabezado. */
            /**
             * Tipos que el selector ofrece: los activos y los que el tercero ya tiene. Un
             * tipo inactivo no se asigna a un tercero que no lo tenía, pero el que ya lo
             * tiene lo conserva (se ve marcado como inactivo).
             */
            assignableTypes() {
                const kept = new Set([...this.initialTypeIds, ...this.selectedTypeIds]);
                return this.thirdPartyTypes
                    .filter((type) => type.active !== false || kept.has(String(type.id)))
                    .map((type) => (type.active === false ? { ...type, description: `${type.description} (inactivo)` } : type));
            },
            selectedTypeNames() {
                return this.thirdPartyTypes
                    .filter((type) => this.selectedTypeIds.includes(String(type.id)))
                    .map((type) => type.description);
            },
            /** El formulario maneja los adjuntos del tercero (solo en `tabs`). */
            hasAttachments() {
                return this.isTabs && this.attachments !== null;
            },
            /** Formularios con catálogo de documentos que aplican al tercero según sus tipos. */
            /** Solo lo que la app definió, para no pisar los valores por defecto. */
            attachmentRules() {
                return Object.fromEntries(Object.entries({
                    accept: this.attachmentAccept,
                    maxSizeMb: this.attachmentMaxSizeMb,
                    hint: this.attachmentHint,
                }).filter(([, value]) => value !== null));
            },
            attachmentForms() {
                return attachmentFormsFor(this.form.thirdPartyTypesId, this.thirdPartyTypes, this.thirdPartyForms);
            },
            /**
             * El perfil tributario (datos `shd_*` que comparten varias apps) tiene
             * pestaña solo si algún tipo elegido tiene asociado ese formulario. Sus
             * campos son obligatorios solo si algún tipo elegido lo exige.
             */
            hasTaxProfile() {
                return this.isTabs
                    && selectedTypesHaveForm(this.form.thirdPartyTypesId, this.thirdPartyTypes, THIRD_PARTY_FORMS.taxProfile);
            },
            /**
             * Secciones del perfil tributario en dos bloques: Información RUT (usuario
             * operativo) y Configuración Avanzada (contabilidad, nunca obligatoria).
             */
            taxSections() {
                const { errors, pending } = this.marksBySection;
                const profile = this.form.taxProfile ?? {};
                const rut = 'Información RUT';
                const advanced = 'Configuración Avanzada';
                const readonlyMark = this.canEditAdvancedTaxProfile ? null : 'Lectura';
                return [
                    { key: 'billing', group: rut, label: 'Datos RUT', description: 'Persona, IVA y formulario', icon: 'ri-government-line', required: this.requirements.legislationTypeId || this.requirements.vatResponsibility, errors: errors.billing, pending: pending.billing },
                    { key: 'responsibilities', group: rut, label: 'Responsabilidades', description: 'Códigos con vigencia', icon: 'ri-file-shield-2-line', required: this.requirements.taxRegimeTypeId, errors: errors.responsibilities, pending: pending.responsibilities, count: (profile.responsibilities || []).length },
                    { key: 'activities', group: rut, label: 'Actividades', description: 'CIIU con fecha de inicio', icon: 'ri-briefcase-4-line', errors: errors.activities, pending: pending.activities, count: (profile.activities || []).length },
                    { key: 'advanced', group: advanced, label: 'Datos Avanzados', description: 'Declarante, residencia y condiciones', icon: 'ri-scales-3-line', errors: errors.advanced, pending: pending.advanced, warning: readonlyMark },
                    { key: 'ica', group: advanced, label: 'Perfiles Municipales', description: 'ICA por municipio', icon: 'ri-building-2-line', errors: errors.ica, pending: pending.ica, count: (profile.municipalProfiles || []).length },
                ];
            },
            /** Opciones del perfil con valores vacíos para lo que el backend no mande. */
            taxOptions() {
                return { ...emptyTaxProfileOptions(), ...this.taxProfileOptions };
            },
            /**
             * Pestañas de extensión: una por formulario `extension` que pidan los
             * tipos elegidos. Sus secciones y su contenido salen del registro de
             * extensiones del paquete.
             */
            /**
             * Formularios de extensión que piden los tipos elegidos y que esta app pinta: los
             * de una extensión que vive en otra app (sin componente registrado ni slots aquí)
             * no abren pestaña.
             */
            activeExtensionForms() {
                if (!this.isTabs) return [];
                return this.thirdPartyForms
                    .filter((form) => form.kind === 'extension'
                        && this.hasExtensionUi(form.code)
                        && selectedTypesHaveForm(this.form.thirdPartyTypesId, this.thirdPartyTypes, form.code));
            },
            activeExtensionCodes() {
                return this.activeExtensionForms.map((form) => form.code);
            },
            extensionTabItems() {
                return this.activeExtensionForms
                    .map((form) => {
                        const extension = thirdPartyExtension(form.code);
                        const sections = (extension?.sections?.length ? extension.sections : [{ key: 'data', label: form.name }])
                            .map((section) => {
                                const keys = (section.fields ?? []).map((field) => `${form.code}.${field}`);
                                return {
                                    ...section,
                                    required: !!section.required || (section.fields ?? []).some((field) => !!this.requirements[field]),
                                    errors: keys.filter((key) => !!this.errors[key]).length,
                                    pending: keys.filter((key) => !this.errors[key] && !!this.pendingFields[key]).length,
                                };
                            });
                        return {
                            key: form.code, label: form.name, icon: extension?.icon ?? 'ri-briefcase-4-line', form, component: extension?.component ?? null, sections,
                            errors: sumMarks(sections, 'errors'), pending: sumMarks(sections, 'pending'),
                        };
                    });
            },
            /**
             * Pestañas de arriba con sus secciones y el total de errores y pendientes
             * de cada una: Información Básica, Perfil Tributario (si aplica) y las de
             * extensión.
             */
            tabItems() {
                const tabs = [
                    { key: BASIC_TAB, label: 'Información Básica', icon: 'ri-file-user-line', sections: this.basicSections, errors: sumMarks(this.basicSections, 'errors'), pending: sumMarks(this.basicSections, 'pending') },
                ];
                if (this.hasTaxProfile) {
                    tabs.push({ key: TAX_TAB, label: 'Perfil Tributario', icon: 'ri-government-line', sections: this.taxSections, errors: sumMarks(this.taxSections, 'errors'), pending: sumMarks(this.taxSections, 'pending') });
                }
                return [...tabs, ...this.extensionTabItems];
            },
            activeTabItem() {
                return this.tabItems.find((tab) => tab.key === this.activeTab) ?? this.tabItems[0];
            },
            /** Sección abierta de la pestaña activa: la elegida o la primera habilitada. */
            activeSection() {
                const sections = this.activeTabItem.sections;
                const chosen = sections.find((section) => section.key === this.activeSections[this.activeTabItem.key] && !section.disabled);
                return (chosen ?? sections.find((section) => !section.disabled) ?? sections[0])?.key ?? null;
            },
            /** Sección abierta con sus marcas (título de la tarjeta y pie). */
            activeSectionItem() {
                return this.activeTabItem.sections.find((section) => section.key === this.activeSection) ?? null;
            },
            /** Todas las secciones habilitadas en orden, de todas las pestañas: el recorrido de Anterior / Siguiente. */
            sectionRoute() {
                return this.tabItems
                    .filter((tab) => !tab.disabled)
                    .flatMap((tab) => tab.sections.filter((section) => !section.disabled).map((section) => ({ tab: tab.key, section })));
            },
            routeIndex() {
                return this.sectionRoute.findIndex((step) => step.tab === this.activeTabItem.key && step.section.key === this.activeSection);
            },
            previousStep() {
                return this.routeIndex > 0 ? this.sectionRoute[this.routeIndex - 1] : null;
            },
            nextStep() {
                return this.routeIndex >= 0 ? (this.sectionRoute[this.routeIndex + 1] ?? null) : null;
            },
            /** Pie de la sección abierta: con errores, con pendientes, completa u opcional. */
            sectionStatus() {
                const section = this.activeSectionItem;
                const errors = Number(section?.errors) || 0;
                const pending = Number(section?.pending) || 0;
                const fields = (count) => (count === 1 ? '1 campo' : `${count} campos`);
                if (errors) return { tone: 'danger', icon: 'ri-error-warning-line', text: `${fields(errors)} con error en esta sección` };
                // Pendiente aún sin validar: aviso tranquilo, texto normal y la marca en ámbar.
                if (pending) return { tone: 'pending', icon: 'ri-error-warning-line', text: `${pending === 1 ? 'Falta' : 'Faltan'} ${fields(pending)} obligatorio${pending === 1 ? '' : 's'} en esta sección` };
                if (section?.required) return { tone: 'success', icon: 'ri-checkbox-circle-line', text: 'Sección completa' };
                return { tone: 'muted', icon: 'ri-information-line', text: 'Sección opcional' };
            },
            /** Campos con error, para saber cuándo una validación agregó pendientes. */
            errorKeys() {
                return Object.keys(this.errors).filter((field) => !!this.errors[field]);
            },
            isColombia() {
                return isColombiaCountry(this.form.countryId, this.countries);
            },
            hasIdentificationTypeSelected() {
                const tid = this.form.identificationTypeId;
                if (tid === '' || tid === null || tid === undefined) return false;
                return !this.isSelectIdZeroInvalid(tid);
            },
            /**
             * Obligatoriedad de los campos raíz según la configuración de los
             * tipos de tercero seleccionados (unión/OR entre tipos).
             */
            requirements() {
                return resolveThirdPartyRequirements(this.form.thirdPartyTypesId, this.thirdPartyTypes, this.thirdPartyForms);
            },
            /**
             * En `tabs` el perfil tributario tiene su pestaña (ver `hasTaxProfile`).
             * En `sheet` (Empresa) se ve siempre: la empresa propia usa el mismo
             * perfil que cualquier tercero, para evaluarla como compradora y vendedora.
             */
            showBillingSection() {
                return this.isSheet;
            },
            /**
             * Campos bloqueados mientras se valida o se guarda. Los tipos no
             * bloquean: sin tipos se llena un tercero base.
             */
            fieldsLocked() {
                return this.formLocked;
            },
            /** Grupos informativos del tercero; vacío si se habilitó «Editar». */
            lockedGroups() {
                return this.fieldsUnlocked ? new Set() : new Set(this.lockedFields);
            },
            hasLockedGroups() {
                return this.lockedGroups.size > 0;
            },
            /** Aviso de tercero existente: se cargó uno desde Crear, o lo que ya tiene es informativo. */
            showExistingNotice() {
                return !!this.selectedThirdParty || this.lockedFields.length > 0;
            },
            /** Aviso de número que ya es de otro tercero (al crear, sin uno cargado). */
            showMatchNotice() {
                return !!this.matchedThirdParty && !this.selectedThirdParty;
            },
            /** Qué puede hacer el usuario con los datos que el tercero ya tiene. */
            existingNoticeMessage() {
                if (!this.hasLockedGroups) {
                    return '';
                }
                if (this.fieldsUnlocked) {
                    return 'Ya puedes modificar sus datos.';
                }
                return this.canUnlockFields
                    ? 'Edita sus datos si necesitas actualizarlos.'
                    : 'Solo puedes completar los datos que faltan.';
            },
            matchedName() {
                const match = this.matchedThirdParty ?? {};
                return match.fullName || match.searchName || match.identificationNumber || '';
            },
            /** Tipos que el tercero ya tenía y no se quitan mientras `types` esté bloqueado. */
            protectedTypeIds() {
                return this.isLocked('types') ? this.initialTypeIds : [];
            },
            /**
             * Sin tipo de identificación no hay de dónde derivar el nombre:
             * se abre un campo libre que alimenta full_name.
             */
            showOpenFullNameField() {
                return usesOpenFullName(this.form);
            },
            /** NIT (código DIAN 31): persona jurídica. */
            isNit() {
                return isNitIdentificationType(this.form, this.identificationTypes);
            },
            /** Cédula de ciudadanía (código DIAN 13): admite DV opcional. */
            isCitizenId() {
                return isCitizenIdIdentificationType(this.form, this.identificationTypes);
            },
            showNaturalPersonNameFields() {
                if (!this.hasIdentificationTypeSelected) return false;
                return !this.isNit;
            },
            showLegalPersonCompanyField() {
                if (!this.hasIdentificationTypeSelected) return false;
                return this.isNit;
            },
            /** El DV solo aplica a NIT (obligatorio) y a cédula (opcional). */
            showDvField() {
                return this.isNit || this.isCitizenId;
            },
            /** Pasaporte y documento de extranjero admiten letras en el número. */
            allowsAlphanumericIdentification() {
                return allowsAlphanumericIdentificationNumber(this.form, this.identificationTypes);
            },
            identificationNumberMaxLength() {
                return IDENTIFICATION_NUMBER_MAX_LENGTH;
            },
            selectedIdentificationType() {
                return this.identificationTypes.find(
                    type => String(type.id) === String(this.form.identificationTypeId)
                ) ?? null;
            },
            shouldRequireIssuanceCity() {
                return resolveRequireIssuanceCity(this.form, this.identificationTypes);
            },
            colombiaCountryId() {
                return this.countries.find((country) => isColombiaCountry(country.id, this.countries))?.id ?? null;
            },
            /**
             * Valor inicial del componente de dirección. La columna `address` del
             * tercero manda: la API y la importación solo actualizan ese texto, así
             * que si la dirección estructurada guardada ya no coincide con él, se
             * muestra el texto libre.
             */
            addressInitialValue() {
                const addressData = this.form.addressData;
                if (addressData && (addressData.full_address ?? '') === (this.form.address ?? '')) {
                    return addressData;
                }
                return {
                    address_mode: 'simple',
                    full_address: this.form.address || null,
                    city_id: this.form.cityId || null,
                };
            },
            /** Con dirección estructurada la ciudad sale del modal: país, departamento y ciudad quedan fijos. */
            locationLockedByAddress() {
                const addressData = this.addressInitialValue;
                return this.isStructuredAddressData(addressData) && !!addressData.city_id;
            },
        },
        watch: {
            /**
             * El bloque `taxProfile` existe desde el inicio. Se guarda una copia
             * del perfil para restaurarlo si se cierra su pestaña (también cuando la
             * página cambia el objeto del formulario, p. ej. Editar al montar).
             */
            modelValue: {
                immediate: true,
                handler(form) {
                    ensureTaxProfile(form);
                    this.taxSnapshot = snapshotTaxFields(form);
                },
            },
            /** `taxRegimeTypeId` refleja las responsabilidades vigentes hoy (obligatoriedad y API). */
            'form.taxProfile.responsibilities': {
                deep: true,
                handler() {
                    const ids = currentResponsibilityIds(this.form.taxProfile);
                    const current = (this.form.taxRegimeTypeId ?? []).map(Number);
                    if (ids.length !== current.length || ids.some((id) => !current.includes(id))) {
                        this.form.taxRegimeTypeId = ids;
                    }
                },
            },
            /**
             * Una validación que agrega pendientes abre la primera pestaña que los
             * tenga, salvo que la actual también tenga. Corregir campos solo quita
             * pendientes y no cambia de pestaña.
             */
            errorKeys(newKeys, oldKeys) {
                if (!this.isTabs) return;
                const added = newKeys.some((field) => !oldKeys.includes(field));
                if (added) this.openFirstTabWithErrors();
            },
            identificationNumberExists(exists) {
                if (exists && this.isTabs) this.openFirstTabWithErrors();
            },
            /** Cada extensión activa tiene su estado en `form.extensions` desde que aparece su pestaña. */
            activeExtensionCodes: {
                immediate: true,
                handler(codes) {
                    ensureThirdPartyExtensionStates(this.form, codes, this.extensionStates);
                    this.$emit('extensions-change', codes);
                },
            },
            /** Si la pestaña abierta desaparece (se quitó el tipo), se vuelve a la básica. */
            tabItems(tabs) {
                const current = tabs.find((tab) => tab.key === this.activeTab);
                if (!current || current.disabled) this.activeTab = BASIC_TAB;
            },
            'form.countryId': function (newValue, oldValue) {
                this.changeSelectDisabled(newValue, oldValue == null);
            },
            'form.regionId': {
                handler(newRegionId, oldRegionId) {
                    if (typeof oldRegionId !== 'undefined' && oldRegionId !== '' && oldRegionId !== null && newRegionId !== oldRegionId) {
                        this.form.cityId = '';
                    }
                    this.filteredCities = [];
                    this.filterCities(newRegionId);
                },
                immediate: false,
            },
            'form.identificationTypeId': function () {
                ['dv', 'companyName', 'firstName', 'firstLastName', 'identificationTypeId', 'issuanceCityId']
                    .forEach(k => this.$emit('clear-error', k));
                if (!this.shouldRequireIssuanceCity) {
                    this.form.issuanceCityId = '';
                }
                // Al pasar de un tipo alfanumérico a uno numérico hay que
                // descartar las letras que ya estuvieran digitadas.
                if (this.form.identificationNumber) {
                    this.form.identificationNumber = sanitizeIdentificationNumber(
                        this.form.identificationNumber,
                        this.allowsAlphanumericIdentification,
                    );
                }
            },
        },
        mounted() {
            if (this.form.regionId) {
                this.filterCities(this.form.regionId);
            }
            if (this.isTabs) {
                window.addEventListener('resize', this.measureViewportHeight);
                this.$nextTick(this.measureViewportHeight);
            }
        },
        beforeUnmount() {
            window.removeEventListener('resize', this.measureViewportHeight);
        },
        methods: {
            /**
             * Alto que cabe en la pantalla sin desplazarse: desde donde empieza el
             * formulario en la página (bajo el título de la página) hasta abajo, menos
             * un margen. Lo usan la columna del perfil y la tarjeta de la sección.
             */
            measureViewportHeight() {
                if (!this.$el?.getBoundingClientRect) return;
                const top = this.$el.getBoundingClientRect().top + window.scrollY;
                const height = Math.round(Math.max(352, window.innerHeight - top - 24));
                if (height !== this.viewportHeight) this.viewportHeight = height;
            },
            /**
             * Pestañas de formulario que abren unos tipos: Perfil Tributario y las de
             * extensión, en el orden de las pestañas. Mismo criterio que `tabItems`.
             */
            formTabsFor(typeIds) {
                const tabs = [];
                if (selectedTypesHaveForm(typeIds, this.thirdPartyTypes, THIRD_PARTY_FORMS.taxProfile)) {
                    tabs.push({ code: TAX_TAB, name: 'Perfil Tributario' });
                }
                this.thirdPartyForms
                    .filter((form) => form.kind === 'extension' && this.hasExtensionUi(form.code) && selectedTypesHaveForm(typeIds, this.thirdPartyTypes, form.code))
                    .forEach((form) => tabs.push({ code: form.code, name: form.name }));
                return tabs;
            },
            /** La app pinta la extensión: la registró o llena sus secciones por slots. */
            hasExtensionUi(formCode) {
                return !!thirdPartyExtension(formCode)
                    || Object.keys(this.$slots).some((name) => name.startsWith(`extension-${formCode}-`));
            },
            /** Pestañas que abre un tipo, para la lista de «+ Tipo». */
            typeTabs(type) {
                return this.formTabsFor([type.id]);
            },
            /**
             * Marca o quita un tipo desde el encabezado (la lista de «+ Tipo» o la X de
             * su etiqueta). Marcarlo abre sus pestañas. Quitarlo cierra las que ningún
             * otro tipo marcado pide:
             * si cierra alguna, pide confirmación y descarta lo diligenciado en ellas.
             * También se puede desmarcar el último: el tercero queda como tercero base.
             */
            async toggleType(type, event) {
                // Solo la casilla de la lista se devuelve a mano; la X no cambia nada si se cancela.
                const checkbox = event?.target?.type === 'checkbox' ? event.target : null;
                const id = String(type.id);
                const wasSelected = this.selectedTypeIds.includes(id);
                if (!this.editableTypes || this.formLocked || (wasSelected && this.protectedTypeIds.includes(id))) {
                    if (checkbox) checkbox.checked = wasSelected;
                    return;
                }
                const current = toThirdPartyTypeIdArray(this.form.thirdPartyTypesId);
                if (!wasSelected) {
                    this.form.thirdPartyTypesId = [...current, type.id];
                    this.clearError('thirdPartyTypesId');
                    return;
                }

                const remaining = current.filter((value) => String(value) !== id);
                const kept = new Set(this.formTabsFor(remaining).map((tab) => tab.code));
                const closing = this.formTabsFor(current).filter((tab) => !kept.has(tab.code));
                if (closing.length) {
                    const many = closing.length > 1;
                    const names = joinNames(closing.map((tab) => tab.name));
                    const confirmed = await showConfirm(
                        'warning',
                        '¡Alerta!',
                        `Al quitar el tipo ${type.description} se ${many ? 'cierran las pestañas' : 'cierra la pestaña'} ${names} y se descarta lo diligenciado en ${many ? 'ellas' : 'ella'}.`,
                        'Sí, quitar',
                    );
                    if (!confirmed) {
                        // El valor no cambió, así que Vue no repinta la casilla: se devuelve a mano.
                        if (checkbox) checkbox.checked = true;
                        return;
                    }
                }
                this.form.thirdPartyTypesId = remaining;
                this.discardForms(closing.map((tab) => tab.code));
            },
            /**
             * Descarta lo diligenciado en los formularios cuyas pestañas se cerraron:
             *  - Perfil Tributario vuelve a como se abrió (vacío al crear, el guardado al editar).
             *  - Cada extensión pierde su estado; si su tipo se vuelve a marcar, se crea
             *    de nuevo con lo guardado (`extensionStates`) o vacío.
             *  - Sus pendientes se quitan.
             *  - Los adjuntos nuevos clasificados en esos formularios quedan sin clasificar.
             */
            discardForms(codes) {
                if (!codes.length) return;
                codes.forEach((code) => {
                    if (code === TAX_TAB) {
                        Object.assign(this.form, JSON.parse(JSON.stringify(this.taxSnapshot)));
                        ensureTaxProfile(this.form);
                        TAX_ERROR_FIELDS.forEach((field) => this.clearError(field));
                        return;
                    }
                    if (this.form.extensions?.[code]) delete this.form.extensions[code];
                    Object.keys(this.errors)
                        .filter((field) => field.startsWith(`${code}.`))
                        .forEach((field) => this.clearError(field));
                });
                this.unclassifyPendingDocuments(codes);
            },
            /** Los adjuntos nuevos clasificados en esos formularios quedan sin clasificar. */
            unclassifyPendingDocuments(codes) {
                if (!this.attachments) return;
                let changed = false;
                const documents = this.attachments.documents.map((document) => {
                    if (!document.pending || !codes.includes(document.formCode)) return document;
                    changed = true;
                    return { ...document, formCode: null, categoryCode: null, typeCode: null, issuedAt: null, expiresAt: null };
                });
                if (changed) this.$emit('update:attachments', { ...this.attachments, documents });
            },
            /** Abre una sección desde el menú o desde Anterior / Siguiente. */
            openSection(tabKey, sectionKey) {
                this.activeTab = tabKey;
                this.activeSections = { ...this.activeSections, [tabKey]: sectionKey };
            },
            goToStep(step) {
                if (!step) return;
                this.openSection(step.tab, step.section.key);
                // Si el comienzo de la tarjeta quedó arriba, fuera de la vista, se vuelve a él.
                this.$nextTick(() => {
                    const card = this.$refs.sectionCard;
                    // La barra superior del tema queda fija encima del contenido.
                    const topbar = document.getElementById('page-topbar')?.offsetHeight ?? 0;
                    const offset = card ? card.getBoundingClientRect().top - topbar - 24 : 0;
                    if (offset >= 0) return;
                    const still = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
                    window.scrollBy({ top: offset, behavior: still ? 'auto' : 'smooth' });
                });
            },
            /** Revisa los documentos por subir; si falta algo, abre Adjuntos y devuelve el mensaje. */
            attachmentsIssue() {
                const message = this.attachments ? pendingAttachmentsIssue(this.attachments, this.attachmentForms) : null;
                if (message) this.showSection('attachments');
                return message;
            },
            /** Abre una sección desde la página: `showSection('contact')` o `showSection('labor', 'employee')`. */
            showSection(sectionKey, tabKey = BASIC_TAB) {
                const tab = this.tabItems.find((item) => item.key === tabKey);
                const section = tab?.sections.find((item) => item.key === sectionKey);
                if (!tab || tab.disabled || !section || section.disabled) return;
                this.activeTab = tabKey;
                this.activeSections = { ...this.activeSections, [tabKey]: sectionKey };
            },
            /**
             * Abre la primera pestaña y sección con errores, salvo que la sección
             * abierta también tenga.
             */
            openFirstTabWithErrors() {
                const withErrors = (item) => Number(item.errors) > 0;
                const current = this.activeTabItem.sections.find((section) => section.key === this.activeSection);
                if (current && withErrors(current)) return;
                const tab = this.tabItems.find((item) => !item.disabled && withErrors(item));
                const section = tab?.sections.find(withErrors);
                if (tab && section) this.showSection(section.key, tab.key);
            },
            /** En `sheet` se ven todas las secciones; en `tabs`, solo la abierta. */
            isPaneVisible(sectionKey, tabKey = BASIC_TAB) {
                return this.isSheet || (this.activeTab === tabKey && this.activeSection === sectionKey);
            },
            clearError(field) {
                this.$emit('clear-error', field);
            },
            onIdentificationNumberInput() {
                this.form.identificationNumber = sanitizeIdentificationNumber(
                    this.form.identificationNumber,
                    this.allowsAlphanumericIdentification,
                );
                this.clearError('identificationNumber');
            },
            isSelectIdZeroInvalid(value) {
                return value === 0 || value === '0';
            },
            changeSelectDisabled(countryId, isInitialLoad = false) {
                if (!isColombiaCountry(countryId, this.countries)) {
                    this.selectDisabled = true;
                    if (!isInitialLoad) {
                        this.form.regionId = '';
                        this.form.cityId = '';
                        this.$emit('clear-error', 'regionId');
                        this.$emit('clear-error', 'cityId');
                    }
                } else {
                    this.selectDisabled = false;
                }
            },
            filterCities(regionId) {
                this.filteredCities = [];
                this.showCities = false;
                this.$nextTick(() => {
                    if (Array.isArray(this.cities) && this.cities.length > 0) {
                        const regionKey = (city) => city.regionId ?? city.region_id;
                        this.filteredCities = this.cities.filter(
                            city => String(regionKey(city)) === String(regionId)
                        );
                    }
                    this.showCities = true;
                });
            },
            isControlDisabled(localDisabled = false, group = null) {
                return this.fieldsLocked || localDisabled || (group !== null && this.isLocked(group));
            },
            /** El grupo de campos ya tiene dato en un tercero compartido y no se habilitó. */
            isLocked(group) {
                return this.lockedGroups.has(group);
            },
            /** Misma detección que AddressModal: el payload guardado no trae `address_mode`. */
            isStructuredAddressData(addressData) {
                if (!addressData) return false;
                if (addressData.address_mode) return addressData.address_mode === 'structured';
                return String(addressData.street ?? '').trim() !== ''
                    || String(addressData.type_of_street ?? '').trim() !== '';
            },
            /**
             * `address` conserva el texto completo (lo leen la API y las apps hijas)
             * y `addressData` viaja al backend para guardarse en shd_addresses.
             */
            onAddressUpdate(addressData) {
                this.form.addressData = addressData ? { ...addressData } : null;
                this.form.address = addressData?.full_address ?? '';
                this.clearError('address');
                if (this.isStructuredAddressData(addressData) && addressData.city_id) {
                    this.syncLocationFromAddressCity(addressData.city_id);
                }
            },
            async syncLocationFromAddressCity(cityId) {
                const city = this.cities.find((item) => String(item.id) === String(cityId));
                if (!city) return;
                if (this.colombiaCountryId !== null && String(this.form.countryId) !== String(this.colombiaCountryId)) {
                    this.form.countryId = this.colombiaCountryId;
                }
                const regionId = city.regionId ?? city.region_id;
                if (String(this.form.regionId) !== String(regionId)) {
                    this.form.regionId = regionId;
                    // El watcher del departamento limpia la ciudad: se asigna cuando ya corrió.
                    await this.$nextTick();
                }
                this.form.cityId = city.id;
                ['countryId', 'regionId', 'cityId'].forEach((field) => this.clearError(field));
            },
        },
    };
</script>

<template>
    <div
        :inert="formLocked ? true : undefined"
        :class="{ 'third-party-form--locked': formLocked, 'third-party-form--sheet': isSheet, 'row g-3 align-items-start mb-3': isTabs }"
        :style="isTabs && viewportHeight ? { '--third-party-form-height': `${viewportHeight}px` } : null"
    >
        <!-- Columna lateral: perfil (foto, nombre, identificación, tipos), menú de secciones y firma -->
        <div v-if="isTabs" class="col-12 col-lg-auto third-party-form__side">
            <div class="card mb-0 third-party-form__aside">
                <ThirdPartyFormHeader
                    :attachments="attachments"
                    :name="headerName"
                    :empty-name="newRecordLabel"
                    :initials="headerInitials"
                    :summary="headerSummary"
                    :status="showStatus ? !!form.status : null"
                    :status-disabled="isControlDisabled(false, 'status')"
                    @update:status="form.status = $event"
                    :types="selectedTypeNames"
                    :disabled="fieldsLocked"
                    :protect-saved="isLocked('attachments')"
                    @update:attachments="$emit('update:attachments', $event)"
                >
                    <template v-if="showTypesPicker" #types>
                        <!-- Todo el ancho del perfil: el selector mide ahí cuántas etiquetas caben -->
                        <div class="w-100" style="min-width: 0" data-form-error-anchor="thirdPartyTypesId">
                            <ThirdPartyTypesPicker
                                :types="assignableTypes"
                                :selected-ids="selectedTypeIds"
                                :tabs-of="typeTabs"
                                :locked-ids="protectedTypeIds"
                                :disabled="formLocked"
                                :invalid="!!errors.thirdPartyTypesId"
                                @toggle="toggleType"
                            />
                        </div>
                    </template>
                    <FormNav :groups="tabItems" :active-group="activeTabItem.key" :active-section="activeSection" @select="openSection" />
                </ThirdPartyFormHeader>
            </div>
        </div>
        <div :class="{ 'col-12 col-lg third-party-form__content': isTabs }">
        <div ref="sectionCard" :class="{ 'card mb-0 third-party-form__main': isTabs }">
        <!-- Título de la sección abierta -->
        <div v-if="isTabs && activeSectionItem" class="card-header d-flex flex-wrap align-items-center gap-3 third-party-form__head">
            <div class="flex-grow-1">
                <h5 class="card-title mb-1">{{ activeSectionItem.label }}</h5>
                <p v-if="activeSectionItem.description" class="text-muted mb-0">{{ activeSectionItem.description }}</p>
            </div>
            <!-- Avance: porcentaje de obligatorios llenos en todo el formulario. Ocupa el
                 lugar del botón de guardar hasta completarse (el slot recibe `complete`). -->
            <Transition name="third-party-form-fade">
            <div v-if="completion && !isComplete" class="third-party-form__completion flex-shrink-0" :title="completion.title" role="progressbar" :aria-valuenow="completion.percent" aria-valuemin="0" aria-valuemax="100" :aria-label="completion.title">
                <div class="d-flex align-items-baseline justify-content-between gap-2">
                    <span class="third-party-form__completion-label">Completado</span>
                    <span class="third-party-form__completion-value" :class="{ 'is-done': completion.percent === 100 }">{{ completion.percent }}%</span>
                </div>
                <div class="progress third-party-form__completion-bar">
                    <div class="progress-bar" :class="completion.percent === 100 ? 'bg-success' : 'bg-primary'" :style="{ width: `${completion.percent}%` }"></div>
                </div>
            </div>
            </Transition>
            <!-- Botones de la página (Cancelar, Guardar): arriba y siempre a la vista -->
            <div v-if="$slots.actions" class="d-flex flex-wrap gap-2 flex-shrink-0">
                <slot name="actions" :complete="isComplete" :completion="completion" />
            </div>
        </div>
        <!--
            Tercero que ya existe: el número digitado es de otro tercero, o se cargó uno.
            En `tabs`, a todo el ancho bajo el título, como un segundo encabezado.
        -->
        <template v-if="showMatchNotice || showExistingNotice">
            <div
                v-if="showMatchNotice"
                class="alert alert-light d-flex flex-wrap align-items-center gap-2 py-2 mb-0"
                :class="isTabs ? 'third-party-form__band' : 'px-3 mb-3'"
                role="status"
            >
                <i class="ri-information-line fs-16 text-muted flex-shrink-0"></i>
                <span class="flex-grow-1">
                    <span class="text-muted fw-medium">Tercero existente. Es </span><span class="fw-bold text-primary">{{ matchedName }}</span><span v-if="matchedThirdParty.inModule" class="text-muted fw-medium">. {{ suggestionInModuleLabel }}.</span>
                </span>
                <button
                    v-if="!matchedThirdParty.inModule"
                    type="button"
                    class="btn btn-link p-0 fw-medium text-decoration-none flex-shrink-0"
                    :disabled="formLocked"
                    @click="$emit('select-existing', matchedThirdParty)"
                >
                    Usar este tercero<i class="ri-arrow-right-line align-bottom ms-1"></i>
                </button>
            </div>
            <div
                v-else
                class="alert alert-success d-flex flex-wrap align-items-center gap-2 py-2 mb-0"
                :class="isTabs ? 'third-party-form__band' : 'px-3 mb-3'"
                role="status"
            >
                <i class="ri-checkbox-circle-line fs-16 text-success flex-shrink-0"></i>
                <span class="flex-grow-1 text-body">
                    <span class="fw-semibold text-success">Tercero existente en DOMA.</span>
                    {{ existingNoticeMessage }}
                </span>
                <!-- Acciones como texto, igual que «Usar este tercero» -->
                <span class="d-flex align-items-center gap-3 flex-shrink-0">
                    <button v-if="canUnlockFields && hasLockedGroups && !fieldsUnlocked" type="button" class="btn btn-link p-0 fw-medium text-decoration-none" :disabled="formLocked" @click="fieldsUnlocked = true">
                        <i class="ri-pencil-line align-bottom me-1"></i>Editar datos
                    </button>
                    <button v-if="selectedThirdParty" type="button" class="btn btn-link p-0 fw-medium text-decoration-none text-muted" :disabled="formLocked" @click="$emit('clear-existing')">
                        <i class="ri-close-line align-bottom me-1"></i>Quitar
                    </button>
                </span>
            </div>
        </template>
        <!-- --third-party-pane-padding: lo usan los bloques que llegan al borde de la tarjeta (p. ej. correos con `flush`). -->
        <div :class="{ 'card-body p-4 third-party-form__pane': isTabs }">
        <!-- Identificación -->
        <div v-show="isPaneVisible('identification')" :class="{ 'third-party-form__section': isSheet }" :role="isTabs ? 'tabpanel' : undefined">
            <div v-if="isSheet" class="third-party-form__section-head">
                <h6>Identificación</h6>
                <p v-if="sectionHints.identification">{{ sectionHints.identification }}</p>
            </div>
            <div>
                <div class="row mb-3 g-3">
                    <!-- Tipos Tercero (solo `sheet`: en `tabs` van en el encabezado) -->
                    <div v-if="isSheet" class="col-12" data-form-error-anchor="thirdPartyTypesId">
                        <label for="sel_tipo_tercero" class="form-label">Tipos Tercero</label>
                        <Select2
                            v-model="form.thirdPartyTypesId"
                            :options="assignableTypes"
                            :multiple="true"
                            value-field="id"
                            text-field="description"
                            placeholder="Seleccione..."
                            :disabled="formLocked"
                            :show-validation-error="!!errors.thirdPartyTypesId"
                            @change="clearError('thirdPartyTypesId')"
                        />
                    </div>
                    <!-- Tipo Identificación -->
                    <div class="col-3" data-form-error-anchor="identificationTypeId">
                        <label for="sel_tipo_identificacion" class="form-label">Tipo de identificación<span v-if="requirements.identificationTypeId" class="text-danger ms-1">*</span></label>
                        <Select2
                            v-model="form.identificationTypeId"
                            :options="identificationTypes"
                            value-field="id"
                            text-field="description"
                            placeholder="Seleccione..."
                            :disabled="isControlDisabled(!canEditIdentificationData, 'identificationTypeId')"
                            :show-validation-error="!!errors.identificationTypeId"
                            @change="clearError('identificationTypeId')"
                        />
                    </div>
                    <!-- Número Identificación -->
                    <div class="col" data-form-error-anchor="identificationNumber">
                        <label for="identificationNumber" class="form-label">Número de identificación<span v-if="hasIdentificationTypeSelected" class="text-danger ms-1">*</span></label>
                        <IdentificationNumberInput
                            v-model="form.identificationNumber"
                            id="identificationNumber"
                            :url="selectedThirdParty ? '' : identificationSuggestionsUrl"
                            :in-module-label="suggestionInModuleLabel"
                            :class="{ 'form-control--validation-error': (identificationNumberExists && !matchedThirdParty) || errors.identificationNumber }"
                            :maxlength="identificationNumberMaxLength"
                            placeholder="Ej. 1023456789"
                            :disabled="isControlDisabled(!canEditIdentificationData, 'identificationNumber')"
                            @input="onIdentificationNumberInput"
                            @select="$emit('select-existing', $event)"
                        />
                        <span v-if="identificationNumberExists && !selectedThirdParty && !matchedThirdParty" class="text-danger" style="font-size: .875em;">Ya existe la identificación en el sistema!</span>
                        <span v-if="!canEditIdentificationData" class="text-danger mb-2 mt-1" style="font-size: .875em;">Tiene cartera/comprobantes asociados.</span>
                    </div>
                    <!-- Dígito Verificación -->
                    <div v-show="showDvField" class="col" data-form-error-anchor="dv">
                        <label for="dv" class="form-label">Dígito de verificación<span v-if="isNit" class="text-danger ms-1">*</span></label>
                        <input
                            v-model="form.dv"
                            type="text" class="form-control"
                            id="dv"
                            maxlength="1"
                            placeholder="0 a 9"
                            :disabled="isControlDisabled(!canEditIdentificationData, 'identificationNumber')"
                            :class="{ 'form-control--validation-error': errors.dv }"
                            @input="form.dv = (form.dv || '').replace(/[^0-9]/g, ''); clearError('dv')"
                        >
                    </div>
                    <!-- Lugar de expedición -->
                    <div class="col-3" v-if="showCities" data-form-error-anchor="issuanceCityId">
                        <label for="issuanceCityId" class="form-label">Lugar de expedición<span v-if="shouldRequireIssuanceCity" class="text-danger ms-1">*</span></label>
                        <Select2
                            v-model="form.issuanceCityId"
                            :options="cities"
                            :disabled="isControlDisabled(!shouldRequireIssuanceCity, 'issuanceCityId')"
                            value-field="id"
                            text-field="description"
                            placeholder="Seleccione..."
                            :show-validation-error="!!errors.issuanceCityId"
                            @change="clearError('issuanceCityId')"
                        />
                    </div>
                </div>
                <div class="row g-3 mb-2">
                    <!-- Persona natural -->
                    <template v-if="showNaturalPersonNameFields">
                        <div class="col-3" data-form-error-anchor="firstName">
                            <label for="firstName" class="form-label">Primer nombre<span class="text-danger ms-1">*</span></label>
                            <input v-model="form.firstName" type="text" class="form-control" id="firstName" maxlength="150" placeholder="Ej. Juan" :disabled="isControlDisabled(false, 'firstName')" :class="{ 'form-control--validation-error': errors.firstName }" @input="clearError('firstName')">
                        </div>
                        <div class="col-3">
                            <label for="otherName" class="form-label">Otros nombres</label>
                            <input v-model="form.otherName" type="text" class="form-control" id="otherName" maxlength="150" placeholder="Ej. Carlos" :disabled="isControlDisabled(false, 'otherName')">
                        </div>
                        <div class="col-3" data-form-error-anchor="firstLastName">
                            <label for="firstLastName" class="form-label">Primer apellido<span class="text-danger ms-1">*</span></label>
                            <input v-model="form.firstLastName" type="text" class="form-control" id="firstLastName" maxlength="150" placeholder="Ej. Pérez" :disabled="isControlDisabled(false, 'firstLastName')" :class="{ 'form-control--validation-error': errors.firstLastName }" @input="clearError('firstLastName')">
                        </div>
                        <div class="col-3">
                            <label for="secondLastName" class="form-label">Segundo apellido</label>
                            <input v-model="form.secondLastName" type="text" class="form-control" id="secondLastName" maxlength="150" placeholder="Ej. Gómez" :disabled="isControlDisabled(false, 'secondLastName')">
                        </div>
                        <!-- En pestañas el nombre ya se ve en el perfil lateral. -->
                        <div v-if="!isTabs" class="col-12 mt-2">
                            <label class="form-label text-muted">
                                Nombre ingresado:
                                <span v-if="form.firstName || form.otherName || form.firstLastName || form.secondLastName" class="fw-bold border-bottom">
                                    {{ [form.firstName, form.otherName, form.firstLastName, form.secondLastName].filter(Boolean).join(' ') }}
                                </span>
                                <span v-else class="text-muted">...</span>
                            </label>
                        </div>
                    </template>
                    <!-- Persona con NIT -->
                    <template v-else-if="showLegalPersonCompanyField">
                        <div class="col-12 mb-2" data-form-error-anchor="companyName">
                            <label for="companyName" class="form-label">Razón social<span class="text-danger ms-1">*</span></label>
                            <input v-model="form.companyName" type="text" class="form-control" id="companyName" maxlength="150" placeholder="Nombre de la empresa" :disabled="isControlDisabled(false, 'companyName')" :class="{ 'form-control--validation-error': errors.companyName }" @input="clearError('companyName')">
                        </div>
                    </template>
                    <!--
                        Sin tipo de identificación: no hay nombres ni razón social que
                        derivar, así que se captura el nombre libre que alimenta full_name.
                    -->
                    <template v-else-if="showOpenFullNameField">
                        <div class="col-12 mb-2" data-form-error-anchor="fullName">
                            <label for="fullName" class="form-label">Nombre<span class="text-danger ms-1">*</span></label>
                            <input
                                v-model="form.fullName"
                                type="text" class="form-control"
                                id="fullName"
                                maxlength="255"
                                placeholder="Nombre o razón social"
                                :disabled="isControlDisabled(false, 'fullName')"
                                :class="{ 'form-control--validation-error': errors.fullName }"
                                @input="clearError('fullName')"
                            >
                            <span class="text-muted" style="font-size: .875em;">
                                Al no indicar tipo de identificación, este es el nombre para identificar el tercero.
                            </span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
        <!-- Dirección -->
        <div v-show="isPaneVisible('location')" :class="{ 'third-party-form__section': isSheet }" :role="isTabs ? 'tabpanel' : undefined">
            <div v-if="isSheet" class="third-party-form__section-head">
                <h6>Ubicación</h6>
                <p v-if="sectionHints.location">{{ sectionHints.location }}</p>
            </div>
            <div>
                <div class="row g-3">
                    <!-- País -->
                    <div class="col-4" data-form-error-anchor="countryId">
                        <label for="pais">País<span v-if="requirements.countryId" class="text-danger ms-1">*</span></label>
                        <Select2
                            v-model="form.countryId"
                            :options="countries"
                            value-field="id"
                            text-field="description"
                            placeholder="Seleccione..."
                            :disabled="isControlDisabled(locationLockedByAddress, 'countryId')"
                            :show-validation-error="!!errors.countryId"
                            @change="clearError('countryId'); clearError('regionId'); clearError('cityId')"
                        />
                    </div>
                    <!-- Departamento -->
                    <div class="col-4" data-form-error-anchor="regionId">
                        <label for="departamento">Departamento<span v-if="isColombia" class="text-danger ms-1">*</span></label>
                        <Select2
                            v-model="form.regionId"
                            :options="regions"
                            :disabled="isControlDisabled(selectDisabled || locationLockedByAddress, 'regionId')"
                            value-field="id"
                            text-field="description"
                            placeholder="Seleccione..."
                            :show-validation-error="!!errors.regionId"
                            @change="clearError('regionId')"
                        />
                    </div>
                    <!-- Ciudad -->
                    <div class="col-4" v-if="showCities" data-form-error-anchor="cityId">
                        <label for="ciudad">Ciudad<span v-if="isColombia" class="text-danger ms-1">*</span></label>
                        <Select2
                            v-model="form.cityId"
                            :options="filteredCities"
                            :disabled="isControlDisabled(selectDisabled || locationLockedByAddress, 'cityId')"
                            value-field="id"
                            text-field="description"
                            placeholder="Seleccione..."
                            :show-validation-error="!!errors.cityId"
                            @change="clearError('cityId')"
                        />
                    </div>
                </div>
                <!-- Por qué Departamento y Ciudad están deshabilitados -->
                <span v-if="!locationLockedByAddress && selectDisabled" class="text-muted d-block mt-1 fs-12">
                    <i class="ri-information-line align-bottom me-1"></i>{{ form.countryId ? 'Departamento y ciudad solo aplican para Colombia.' : 'Elija primero el país para elegir departamento y ciudad.' }}
                </span>
                <span v-if="locationLockedByAddress" class="text-info d-block mt-1" style="font-size: .875em;">
                    <i class="ri-information-line align-bottom me-1"></i>
                    La ubicación sale de la dirección estructurada. Para cambiarla, edite la dirección.
                </span>
                <!-- Dirección: texto libre o estructurada con mapa (componente estándar de direcciones) -->
                <div class="mt-3" data-form-error-anchor="address">
                    <AddressModal
                        v-model="showAddressModal"
                        :cities="cities"
                        :initial-value="addressInitialValue"
                        :preset-city-id="form.cityId"
                        :required="requirements.address"
                        :disabled="isControlDisabled(false, 'address')"
                        :show-validation-error="!!errors.address"
                        @update:address="onAddressUpdate"
                        @input="clearError('address')"
                    />
                </div>
            </div>
        </div>
        <!-- Contacto -->
        <div v-show="isPaneVisible('contact')" :class="{ 'third-party-form__section': isSheet }" :role="isTabs ? 'tabpanel' : undefined">
            <div v-if="isSheet" class="third-party-form__section-head">
                <h6>Contacto</h6>
                <p v-if="sectionHints.contact">{{ sectionHints.contact }}</p>
            </div>
            <div>
                <div class="row g-3">
                    <div class="col-6" data-form-error-anchor="phoneNumber">
                        <label for="phoneCode" class="form-label">Teléfono 1<span v-if="requirements.phoneNumber" class="text-danger ms-1">*</span></label>
                        <InputDialingCodes
                            :url="dialingCodesUrl"
                            v-model:selectedCode="form.phoneCode"
                            v-model="form.phoneNumber"
                            :invalid="!!errors.phoneNumber"
                            :disabled="isControlDisabled(false, 'phoneNumber')"
                            @update:modelValue="clearError('phoneNumber')"
                        />
                    </div>
                    <div class="col-6">
                        <label for="contactPhoneCode" class="form-label">Teléfono 2</label>
                        <InputDialingCodes
                            :url="dialingCodesUrl"
                            v-model:selectedCode="form.contactPhoneCode"
                            v-model="form.contactPhoneNumber"
                            :disabled="isControlDisabled(false, 'contactPhoneNumber')"
                        />
                    </div>
                </div>
                <!-- Campos de contacto propios del padre (p. ej. página web y correos de Empresa). -->
                <slot name="contact" :emails-locked="isControlDisabled(false, 'emails')" />
            </div>
        </div>
        <!-- Perfil Tributario: en `tabs` una sección por vez; en `sheet` (Empresa), todas en filas -->
        <template v-if="isTabs || showBillingSection">
            <div v-for="section in taxSections" v-show="isPaneVisible(section.key, taxTab)" :key="`tax-${section.key}`" :class="{ 'third-party-form__section': isSheet }" :role="isTabs ? 'tabpanel' : undefined">
                <div v-if="isSheet" class="third-party-form__section-head">
                    <h6>{{ section.label }}</h6>
                    <p>{{ section.group }}</p>
                </div>
                <div>
                    <TaxRutSection
                        v-if="section.key === 'billing'"
                        :form="form"
                        :taxpayer-types="taxpayerTypes"
                        :legislation-types="legislationTypes"
                        :options="taxOptions"
                        :requirements="requirements"
                        :errors="errors"
                        :disabled="isControlDisabled(false, 'taxRut')"
                        @clear-error="clearError"
                    />
                    <TaxResponsibilitiesSection
                        v-else-if="section.key === 'responsibilities'"
                        :form="form"
                        :tax-regime-types="taxRegimeTypes"
                        :options="taxOptions"
                        :requirements="requirements"
                        :errors="errors"
                        :disabled="isControlDisabled(false, 'taxResponsibilities')"
                        @clear-error="clearError"
                    />
                    <TaxActivitiesSection
                        v-else-if="section.key === 'activities'"
                        :form="form"
                        :options="taxOptions"
                        :search-url="ciiuSearchUrl"
                        :errors="errors"
                        :disabled="isControlDisabled(false, 'taxActivities')"
                    />
                    <TaxAdvancedSection
                        v-else-if="section.key === 'advanced'"
                        :form="form"
                        :options="taxOptions"
                        :countries="countries"
                        :readonly="!canEditAdvancedTaxProfile"
                        :disabled="isControlDisabled(false, 'taxAdvanced')"
                    />
                    <MunicipalIcaSection
                        v-else-if="section.key === 'ica'"
                        :form="form"
                        :cities="cities"
                        :options="taxOptions"
                        :readonly="!canEditAdvancedTaxProfile"
                        :disabled="isControlDisabled(false, 'municipalProfiles')"
                    />
                </div>
            </div>
        </template>
        <!-- Estado en `sheet` (controlado por prop) -->
        <div class="row" v-if="showStatus && isSheet">
            <div class="col-12 d-flex align-items-center">
                <label class="form-check-label me-3" for="customSwitchsizesm">Estado</label>
                <div class="form-check form-switch form-switch-md" dir="ltr">
                    <input v-model="form.status" type="checkbox" class="form-check-input" id="customSwitchsizesm" :disabled="isControlDisabled(false, 'status')">
                </div>
            </div>
        </div>
        <template v-if="isTabs">
            <!-- Adjuntos del tercero -->
            <div v-if="hasAttachments" v-show="isPaneVisible('attachments')" class="third-party-form__fill" role="tabpanel">
                <AttachmentsSection
                    :model-value="attachments"
                    :forms="attachmentForms"
                    :disabled="fieldsLocked"
                    :protect-saved="isLocked('attachments')"
                    v-bind="attachmentRules"
                    flush
                    @update:model-value="$emit('update:attachments', $event)"
                />
            </div>
            <!-- Secciones propias de la página en Información Básica -->
            <div v-for="section in extraSections" v-show="isPaneVisible(section.key)" :key="section.key" role="tabpanel">
                <slot :name="`section-${section.key}`" />
            </div>
            <!-- Formularios de extensión: una pestaña por formulario que piden los tipos -->
            <template v-for="tab in extensionTabItems" :key="tab.key">
                <div v-for="section in tab.sections" v-show="isPaneVisible(section.key, tab.key)" :key="`${tab.key}-${section.key}`" class="third-party-form__fill" role="tabpanel">
                    <component
                        :is="tab.component"
                        v-if="tab.component"
                        :form="form"
                        :section="section.key"
                        :definition="tab.form"
                        :requirements="requirements"
                        :errors="errors"
                        :disabled="isControlDisabled(false, `extensions.${tab.key}`)"
                        :options="extensionOptions[tab.key] ?? {}"
                        :urls="extensionUrls[tab.key] ?? {}"
                        @clear-error="clearError"
                    />
                    <slot v-else :name="`extension-${tab.key}-${section.key}`" :tab="tab" :section="section">
                        <div class="text-center text-muted py-5">
                            <i class="ri-file-list-3-line fs-36 d-block mb-2"></i>
                            Sin datos adicionales.
                        </div>
                    </slot>
                </div>
            </template>
        </template>
        </div>
        <!-- Pie: lo que falta en la sección y el paso a la anterior o la siguiente -->
        <div v-if="isTabs" class="card-footer d-flex flex-wrap align-items-center gap-2 py-2 px-4">
            <span class="flex-grow-1 d-flex align-items-center gap-2 fs-13 third-party-form__status" :class="`third-party-form__status--${sectionStatus.tone}`" role="status">
                <i :class="sectionStatus.icon" class="fs-15" aria-hidden="true"></i>{{ sectionStatus.text }}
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
/*
 * Columna lateral: ancho fijo en escritorio y fija al desplazarse; el menú se
 * desplaza dentro si no cabe a lo alto. Cuando se apila, va a todo el ancho.
 */
@media (min-width: 992px) {
    .third-party-form__side {
        width: 18rem;
        position: sticky;
        top: calc(var(--vz-header-height, 70px) + 1.5rem);
        /* Sticky crea su propio apilamiento: sin esto, la columna de la sección (que
           va después) tapa lo que la lateral abre hacia ella (el selector de tipos).
           Por encima de la cabecera fija de la sección (z-index 3). */
        z-index: 4;
    }

    /* Alto fijo, el que queda de pantalla desde donde empieza el formulario
       (`--third-party-form-height`, medido al montar y al cambiar la ventana): la
       columna no se desplaza, su menú sí. */
    .third-party-form__aside {
        height: var(--third-party-form-height, calc(100vh - var(--vz-header-height, 70px) - 3rem));
        min-height: 22rem;
    }

    /* La sección mide al menos lo mismo que la columna lateral: el pie (Anterior /
       Siguiente) queda siempre abajo y no salta al cambiar de sección. */
    .third-party-form__main {
        min-height: max(22rem, var(--third-party-form-height, calc(100vh - var(--vz-header-height, 70px) - 3rem)));
    }
}

/* La sección puede encogerse por debajo del ancho de su contenido (filtros en una
   fila, tablas): sin esto, un contenido ancho la manda bajo la columna lateral. */
.third-party-form__content {
    min-width: 0;
}

.third-party-form__main {
    display: flex;
    flex-direction: column;
}

/* Aviso de tercero existente en `tabs`: franja de borde a borde bajo el título, sin esquinas. */
.third-party-form__pane {
    --third-party-pane-padding: 1.5rem;
    /* Columna: un panel puede ocupar todo el alto de la tarjeta (Adjuntos). */
    display: flex;
    flex-direction: column;
}

.third-party-form__fill {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
}

.third-party-form__band {
    border-width: 0 0 1px;
    border-radius: 0;
    padding-left: 1.5rem;
    padding-right: 1.5rem;
}

/* Pie de la sección: solo el error va en rojo; el pendiente, en gris con el ícono ámbar. */
.third-party-form__status--danger {
    color: var(--vz-danger-text-emphasis);
}

.third-party-form__status--pending {
    color: var(--vz-secondary-color);
}

.third-party-form__status--pending i {
    color: var(--vz-warning);
}

.third-party-form__status--success {
    color: var(--vz-success-text-emphasis);
}

.third-party-form__status--muted {
    color: var(--vz-secondary-color);
}

/* El título de la sección y los botones quedan fijos bajo la barra superior del tema. */
.third-party-form__head {
    position: sticky;
    top: var(--vz-header-height, 70px);
    z-index: 3;
    background-color: var(--vz-card-bg, var(--vz-secondary-bg));
    border-top-left-radius: inherit;
    border-top-right-radius: inherit;
}

.third-party-form__completion {
    width: 9rem;
}

.third-party-form-fade-enter-active,
.third-party-form-fade-leave-active {
    transition: opacity 0.2s ease;
}

.third-party-form-fade-enter-from,
.third-party-form-fade-leave-to {
    opacity: 0;
}

.third-party-form__completion-label {
    font-size: 0.75rem;
    color: var(--vz-secondary-color);
}

.third-party-form__completion-value {
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--vz-body-color);
    font-variant-numeric: tabular-nums;
}

.third-party-form__completion-value.is-done {
    color: var(--vz-success-text-emphasis);
}

.third-party-form__completion-bar {
    height: 0.25rem;
    margin-top: 0.3rem;
    background-color: var(--vz-border-color);
}

.third-party-form__completion-bar .progress-bar {
    transition: width 0.3s ease;
}

.third-party-form__main > .card-body {
    flex: 1 1 auto;
}

.third-party-form--locked {
    opacity: 0.72;
    cursor: not-allowed;
}

/* Variante `sheet`: mismas medidas que la hoja de lectura de Empresa. */
.third-party-form__section {
    display: grid;
    grid-template-columns: 200px minmax(0, 1fr);
    gap: 24px;
    padding: 22px 28px;
    border-top: 1px solid var(--vz-border-color);
}

.third-party-form__section:first-child {
    border-top: 0;
}

.third-party-form__section-head h6 {
    margin: 0 0 4px;
    font-size: 15px;
    font-weight: 600;
}

.third-party-form__section-head p {
    margin: 0;
    font-size: 13px;
    color: var(--vz-secondary-color);
}

/* Rótulos como los de la hoja de lectura, para que el valor se vuelva campo sin cambiar de cara. */
.third-party-form--sheet label,
.third-party-form--sheet :deep(.address-modal-trigger label) {
    margin-bottom: 4px;
    font-size: 12px;
    font-weight: 400;
    color: var(--vz-secondary-color);
}

@media (max-width: 991.98px) {
    .third-party-form__section {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
