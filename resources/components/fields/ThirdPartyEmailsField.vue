<script>
import AutocompleteCreatableInput from './AutocompleteCreatableInput.vue';
import Select2 from './Select2.vue';
import '../grid.css';
import { emailAvatarInitial, emailAvatarStyle, suggestEmail } from '../../utils/thirdPartyEmails.js';

/**
 * Filas visibles antes de desplazarse, solo cuando la tarjeta que la contiene no
 * tiene alto fijo (p. ej. Empresa). Con alto fijo, la tabla llega hasta su borde.
 */
const MAX_VISIBLE_ROWS = 8;
/** Alto mínimo de la zona con scroll (px), para que nunca quede aplastada. */
const MIN_SCROLL_HEIGHT = 150;

/**
 * Card de creación/asignación de correos de un tercero (compartida entre los
 * módulos Terceros y Empresa).
 *
 * Cada fila = un correo (existente o nuevo) + los TIPOS seleccionados para él
 * (multiselect). Una fila con N tipos genera N vínculos tercero-email-tipo.
 * Nada se persiste aquí: el padre pide `toPayload()` al guardar y el backend
 * crea el email (si es nuevo) y los links al confirmar.
 *
 * v-model: [{ key, email: {id,label,isNew,inactive}|null, emailTypeIds: [] }]
 */
export default {
    name: 'ThirdPartyEmailsField',

    components: {
        AutocompleteCreatableInput,
        Select2,
    },

    props: {
        /** Ruta de búsqueda de correos de la app (`?q=&limit=`). */
        searchUrl: { type: String, default: '/emails/autocomplete/search' },
        modelValue: { type: Array, default: () => [] },
        // Tipos de email a listar (ya vienen filtrados sin el code '00').
        emailTypes: { type: Array, default: () => [] },
        // Correos actuales del tercero para precargar en edición:
        // { thirdPartyEmailsLinks: [], emails: [], emailTypes: [] }
        preload: { type: Object, default: null },
        disabled: { type: Boolean, default: false },
        /** Título de la grilla. */
        title: { type: String, default: 'Correos' },
        /** Marca el título como obligatorio (la regla la decide el padre en `validate`). */
        required: { type: Boolean, default: false },
        /**
         * Llega a los bordes de la tarjeta que lo contiene: sin bordes laterales ni
         * radio y con margen negativo igual a `--third-party-pane-padding` (lo define
         * el cuerpo de la sección en `ThirdPartyForm`).
         */
        flush: { type: Boolean, default: false },
        /**
         * El padre marcó los correos con error (p. ej. obligatorio sin diligenciar,
         * antes de llegar a `validate`): la grilla se valida para resaltar las celdas.
         */
        invalid: { type: Boolean, default: false },
    },

    emits: ['update:modelValue'],

    data() {
        return {
            rowErrors: {}, // key => { email: bool, types: bool, duplicate: bool }
            /** Alto máximo de la tabla (px) cuando no cabe; null sin límite. */
            scrollHeight: null,
        };
    },

    computed: {
        countLabel() {
            const count = this.rows.filter((row) => row.email).length;
            if (count === 0) return 'Sin correos registrados';
            return count === 1 ? '1 correo' : `${count} correos`;
        },
        rows: {
            get() {
                return this.modelValue;
            },
            set(value) {
                this.$emit('update:modelValue', value);
            },
        },
    },

    watch: {
        invalid(value) {
            if (value) this.validate({ required: this.required });
        },
    },

    mounted() {
        if (this.rows.length === 0) {
            const preloaded = this.buildRowsFromPreload();
            this.rows = preloaded.length > 0 ? preloaded : [this.emptyRow()];
        }
        this.$nextTick(this.measureScroll);
        window.addEventListener('resize', this.measureScroll);
        // Al mostrarse la sección (v-show) o cambiar el contenido, la tabla cambia de
        // tamaño; al cambiar el alto de la pantalla, la tarjeta. Las dos se observan.
        if (typeof ResizeObserver !== 'undefined') {
            this.scrollObserver = new ResizeObserver(() => this.measureScroll());
            this.$nextTick(() => {
                const table = this.$refs.scroller?.querySelector('table');
                if (table) this.scrollObserver.observe(table);
                const card = this.$el?.closest?.('.card');
                if (card) this.scrollObserver.observe(card);
            });
        }
    },

    beforeUnmount() {
        window.removeEventListener('resize', this.measureScroll);
        this.scrollObserver?.disconnect();
    },

    // Las filas cambian de alto (categorías que bajan de línea, avisos): se mide
    // de nuevo tras cada render; measureScroll solo escribe si el valor cambió.
    updated() {
        this.measureScroll();
    },

    methods: {
        emptyRow() {
            return {
                key: crypto.randomUUID(),
                email: null,
                emailTypeIds: [],
            };
        },

        addRow() {
            if (this.disabled) return;
            this.rows = [...this.rows, this.emptyRow()];
            // Con scroll, la fila nueva queda al fondo: se lleva a la vista.
            this.$nextTick(() => {
                const scroller = this.$refs.scroller;
                if (scroller && this.scrollHeight !== null) scroller.scrollTop = scroller.scrollHeight;
            });
        },

        /**
         * Hasta MAX_VISIBLE_ROWS filas la tabla crece con su contenido; desde ahí
         * se limita al alto real de las primeras (cabecera incluida) y se desplaza.
         */
        measureScroll() {
            const scroller = this.$refs.scroller;
            // Oculta (otra sección abierta): se mide al mostrarse.
            if (!scroller || !scroller.offsetParent) return;
            const table = scroller.querySelector('table');
            const available = this.availableHeight(scroller);
            let height = null;
            if (available !== null) {
                // Tarjeta de alto fijo: se desplaza solo si la tabla pasa de su borde.
                if (table && table.offsetHeight > available) height = available;
            } else if (this.rows.length > MAX_VISIBLE_ROWS) {
                const last = scroller.querySelectorAll('tbody > tr')[MAX_VISIBLE_ROWS - 1];
                if (last) height = last.offsetTop + last.offsetHeight;
            }
            if (height !== this.scrollHeight) this.scrollHeight = height;
        },

        /**
         * Alto que cabe entre el comienzo de la tabla y el borde inferior de la tarjeta
         * de alto fijo (su `min-height`), descontando el pie de la grilla y el de la
         * tarjeta. Null si la tarjeta no tiene alto fijo.
         */
        availableHeight(scroller) {
            const card = this.$el?.closest?.('.card');
            if (!card) return null;
            const minHeight = parseFloat(getComputedStyle(card).minHeight);
            if (!minHeight) return null;
            const cardFooter = Array.from(card.children).find((child) => child.classList.contains('card-footer'));
            const gridFoot = this.$el.querySelector('.tp-grid__foot');
            const bottom = card.getBoundingClientRect().top + minHeight - (cardFooter?.offsetHeight ?? 0);
            const available = bottom - scroller.getBoundingClientRect().top - (gridFoot?.offsetHeight ?? 0);
            return Math.max(MIN_SCROLL_HEIGHT, Math.floor(available));
        },

        removeRow(key) {
            if (this.disabled) return;
            const next = this.rows.filter((row) => row.key !== key);
            this.rows = next.length > 0 ? next : [this.emptyRow()];
            this.clearRowError(key);
        },

        /** La única fila vacía no se quita: no habría dónde escribir. */
        isRemovable(row) {
            return this.rows.length > 1 || !!row.email || row.emailTypeIds.length > 0;
        },

        /**
         * Celda del correo en rojo: por la última validación o, al momento, si la
         * fila ya tiene categorías y todavía no tiene correo.
         */
        emailHasError(row) {
            const errors = this.rowErrors[row.key];
            if (errors?.email || errors?.duplicate) return true;
            return !row.email && (row.emailTypeIds?.length ?? 0) > 0;
        },

        /** Motivo del error del correo, para el ícono de la celda; '' sin error. */
        emailErrorText(row) {
            if (this.rowErrors[row.key]?.duplicate) return 'Correo y categoría repetidos: esta combinación ya está asignada.';
            if (!this.emailHasError(row)) return '';
            return (row.emailTypeIds?.length ?? 0) > 0
                ? 'Falta el correo: elíjalo de la lista o créelo.'
                : 'Registre el correo.';
        },

        clearRowError(key) {
            if (!(key in this.rowErrors)) return;
            const next = { ...this.rowErrors };
            delete next[key];
            this.rowErrors = next;
        },

        // Avatar y sugerencia: compartidos con el correo de nómina (utils/thirdPartyEmails.js).
        avatarInitial: emailAvatarInitial,
        avatarStyle: emailAvatarStyle,
        suggestEmail,

        // Precarga (edición): agrupa los links por email => una fila por correo
        // con todos sus tipos seleccionados.
        buildRowsFromPreload() {
            const data = this.preload || {};
            const links = data.thirdPartyEmailsLinks || [];
            const emails = data.emails || [];
            const types = data.emailTypes || [];

            const byEmail = new Map();
            links.forEach((link) => {
                const email = emails.find((e) => e.id === link.emailId);
                if (!email) return;

                if (!byEmail.has(link.emailId)) {
                    byEmail.set(link.emailId, {
                        key: crypto.randomUUID(),
                        email: {
                            id: link.emailId,
                            label: String(email.description ?? ''),
                            isNew: false,
                            inactive: String(email.status ?? '1') === '0',
                        },
                        emailTypeIds: [],
                    });
                }

                const row = byEmail.get(link.emailId);
                // Solo tipos que siguen disponibles en el selector (evita ids huérfanos
                // como el SIN ASIGNAR filtrado); sin repetir.
                const typeAvailable = this.emailTypes.some((t) => t.id === link.emailTypeId)
                    || types.some((t) => t.id === link.emailTypeId);
                if (typeAvailable && !row.emailTypeIds.includes(link.emailTypeId)) {
                    row.emailTypeIds.push(link.emailTypeId);
                }
            });

            return Array.from(byEmail.values());
        },

        /**
         * Valida las reglas de la card. Devuelve { valid, message } y marca las
         * filas con error para resaltarlas.
         *  - Al menos una fila completa (correo + tipo(s)), solo si la card es
         *    obligatoria: lo decide el padre con `{ required }` según el flag
         *    el campo `emails` que exigen los tipos elegidos (catálogo de formularios).
         *  - Toda fila diligenciada: nunca correo sin tipo ni tipo sin correo,
         *    ni filas agregadas vacías. Esto aplica siempre, obligatoria o no.
         *  - Sin repetir el mismo correo con el mismo tipo (entre filas).
         *
         * @param {{ required?: boolean }} options
         */
        validate(options = {}) {
            const required = options.required !== false;
            const errors = {};
            let message = null;

            const isRowEmpty = (row) => !row.email && (!row.emailTypeIds || row.emailTypeIds.length === 0);
            const isRowComplete = (row) => !!row.email && Array.isArray(row.emailTypeIds) && row.emailTypeIds.length > 0;

            const completeRows = this.rows.filter(isRowComplete);

            if (completeRows.length === 0) {
                // Card opcional y sin nada diligenciado: no hay qué validar.
                if (!required && this.rows.every(isRowEmpty)) {
                    this.rowErrors = {};
                    return { valid: true, message: null };
                }
                if (required) {
                    // Marca todas las filas: debe existir al menos un correo con tipo.
                    this.rows.forEach((row) => {
                        errors[row.key] = { email: !row.email, types: !row.emailTypeIds?.length };
                    });
                    this.rowErrors = errors;
                    return { valid: false, message: 'Debe asignar al menos un correo con su tipo.' };
                }
                // Opcional pero con filas a medias: sigue a la validación de abajo.
            }

            // Filas a medias (correo sin tipo, tipo sin correo o fila agregada vacía).
            this.rows.forEach((row) => {
                if (isRowComplete(row) || (isRowEmpty(row) && this.rows.length === 1)) return;
                if (!isRowComplete(row)) {
                    errors[row.key] = {
                        email: !row.email,
                        types: !row.emailTypeIds?.length,
                    };
                    message = 'Hay correos sin diligenciar por completo: cada fila debe tener correo y tipo.';
                }
            });

            // Duplicados correo + tipo entre filas (correo normalizado).
            const seen = new Set();
            this.rows.forEach((row) => {
                if (!isRowComplete(row)) return;
                const emailKey = String(row.email.label ?? '').trim().toLowerCase();
                row.emailTypeIds.forEach((typeId) => {
                    const pair = `${emailKey}|${typeId}`;
                    if (seen.has(pair)) {
                        errors[row.key] = { ...(errors[row.key] ?? {}), duplicate: true };
                        message = 'No puede asignar el mismo correo con el mismo tipo más de una vez.';
                    }
                    seen.add(pair);
                });
            });

            this.rowErrors = errors;

            return { valid: Object.keys(errors).length === 0, message };
        },

        /**
         * Payload para el backend: una entrada por (correo, tipo).
         * [{ emailId, emailValue, isNew, emailTypeId }]
         */
        toPayload() {
            const payload = [];
            this.rows.forEach((row) => {
                if (!row.email || !row.emailTypeIds?.length) return;
                row.emailTypeIds.forEach((typeId) => {
                    payload.push({
                        emailId: row.email.isNew ? null : row.email.id,
                        emailValue: row.email.label,
                        isNew: !!row.email.isNew,
                        emailTypeId: typeId,
                    });
                });
            });
            return payload;
        },
    },
};
</script>

<template>
    <!-- Grilla como las de la ficha del empleado en Iris: cabecera con título y
         contador, columnas con filetes y campos que llenan su celda. -->
    <div class="tp-grid" :class="{ 'is-disabled': disabled, 'tp-grid--flush tp-grid--flush-bottom': flush }">
        <div class="tp-grid__head">
            <div class="tp-grid__head-txt">
                <h6>{{ title }}<span v-if="required" class="text-danger ms-1">*</span></h6>
                <p>{{ countLabel }}</p>
            </div>
        </div>

        <div
            ref="scroller"
            class="tp-grid__scroller"
            :class="{ 'is-scrolling': scrollHeight !== null }"
            :style="scrollHeight !== null ? { maxHeight: `${scrollHeight}px` } : null"
        >
            <table class="tp-grid__table">
                <colgroup>
                    <col :style="{ width: flush ? 'calc(var(--tp-grid-gutter) + 32px)' : '48px' }">
                    <col>
                    <col :style="{ width: '38%' }">
                    <col :style="{ width: '88px' }">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>Correo electrónico</th>
                        <th>Categorías</th>
                        <th class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, index) in rows" :key="row.key">
                        <td class="tp-grid__index">{{ index + 1 }}</td>
                        <td class="is-field" :class="{ 'has-error': emailHasError(row) }">
                            <AutocompleteCreatableInput
                                v-model="row.email"
                                :search-url="searchUrl"
                                placeholder="Buscar o crear correo"
                                label-field="description"
                                inactive-field="status"
                                inactive-value="0"
                                inactive-hint="Este correo está inactivo; se activará al guardar."
                                :suggest-value="suggestEmail"
                                new-badge-text="Nuevo"
                                :disabled="disabled"
                                :has-error="emailHasError(row)"
                                @update:model-value="clearRowError(row.key)"
                            >
                                <!-- Avatar estilo Outlook antes de cada coincidencia -->
                                <template #option-leading="{ row: option }">
                                    <span class="avatar-xxs me-2 flex-shrink-0">
                                        <span
                                            class="avatar-title rounded-circle fs-11"
                                            :style="avatarStyle(option.description)"
                                        >{{ avatarInitial(option.description) }}</span>
                                    </span>
                                </template>
                            </AutocompleteCreatableInput>
                            <span
                                v-if="emailErrorText(row)"
                                class="tp-grid__cell-alert"
                                tabindex="0"
                                :title="emailErrorText(row)"
                                :aria-label="emailErrorText(row)"
                            >
                                <i class="ri-error-warning-line" aria-hidden="true"></i>
                            </span>
                        </td>
                        <td class="is-field" :class="{ 'has-error': !!(rowErrors[row.key]?.types || rowErrors[row.key]?.duplicate) }">
                            <Select2
                                v-model="row.emailTypeIds"
                                :options="emailTypes"
                                :multiple="true"
                                text-field="description"
                                placeholder="Seleccione ..."
                                :disabled="disabled"
                                :show-validation-error="!!(rowErrors[row.key]?.types || rowErrors[row.key]?.duplicate)"
                                @change="clearRowError(row.key)"
                            />
                        </td>
                        <td class="text-center">
                            <button
                                type="button"
                                class="tp-grid__remove"
                                title="Quitar correo"
                                aria-label="Quitar correo"
                                :disabled="disabled || !isRemovable(row)"
                                @click="removeRow(row.key)"
                            >
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="tp-grid__foot">
            <button type="button" class="tp-grid__foot-btn" :disabled="disabled" @click="addRow()">
                <i class="ri-add-line"></i> Agregar correo
            </button>
        </div>
    </div>
</template>
