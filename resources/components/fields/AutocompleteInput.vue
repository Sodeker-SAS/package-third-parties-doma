<script>
/*
 * Autocompletar de DOMA (`resources/js/Components/AutocompleteInput.vue` de las
 * apps), copiado al paquete para que el formulario de terceros se vea y se
 * comporte igual en todas: las copias de cada app no son idénticas y algunas no
 * lo tienen. Sin cambios de comportamiento; los colores fijos pasan a variables
 * del tema con el mismo valor de respaldo.
 */
export default {
    name: 'AutocompleteInput',

    props: {
        modelValue: {
            type: [Array, Number, String],
            default: null
        },

        /** Opciones: lista completa (local) o las que devuelve el padre tras @search (remoto) */
        options: {
            type: Array,
            default: () => []
        },

        placeholder: {
            type: String,
            default: 'Buscar...'
        },

        disabled: {
            type: Boolean,
            default: false,
        },

        valueField: {
            type: String,
            default: 'id'
        },

        primaryField: {
            type: String,
            default: 'label'
        },

        secondaryField: {
            type: String,
            default: ''
        },

        multiple: {
            type: Boolean,
            default: true
        },

        /**
         * true: el padre rellena `options` vía @search (p. ej. API).
         * false: `options` es la lista fija; se filtra en cliente al escribir.
         */
        remote: {
            type: Boolean,
            default: false
        },

        /** Con `remote`, mínimo de caracteres para emitir búsqueda; con local se ignora para filtrar. */
        minChars: {
            type: Number,
            default: 3
        },

        /** Borde de error (mismo criterio que Select2 / `form-control--validation-error`). */
        showValidationError: {
            type: Boolean,
            default: false,
        },

        /**
         * En selección simple local: al enfocar con valor ya elegido, abre el listado
         * completo para permitir reemplazar sin borrar primero.
         * Default false para no cambiar el comportamiento de otros módulos.
         */
        openOnFocusWhenSelected: {
            type: Boolean,
            default: false,
        },
    },

    emits: ['update:modelValue', 'change-option', 'search'],

    data() {
        return {
            search: '',
            results: [],
            selectedItems: [],
            hasSingleSelected: false,
            clearOnNextType: false,
            suppressSearch: false,
            highlightedIndex: -1,
            itemRefs: [],
            dropdownFixedStyle: null,
            portalListenersBound: false,
            /** Modo local: no rellenar el desplegable hasta que el usuario enfoque el input */
            localDropdownActive: false,
        }
    },

    computed: {
        isSingle() {
            return !this.multiple
        },
        hasSelection() {
            if (this.multiple) {
                return Array.isArray(this.modelValue) && this.modelValue.length > 0
            }

            return this.modelValue !== null &&
                this.modelValue !== undefined &&
                this.modelValue !== ''
        }
    },

    watch: {

        disabled(newVal) {
            if (newVal) {
                this.localDropdownActive = false
                this.results = []
                this.highlightedIndex = -1

                // Deshabilitado no es lo mismo que vacío: si ya hay una
                // selección su etiqueta debe seguir a la vista (p. ej. el
                // formulario abierto en solo lectura).
                const label = this.isSingle && this.selectedItems.length > 0
                    ? this.buildLabel(this.selectedItems[0])
                    : ''

                this.setSearchWithoutQuery(label)
            }
        },

        options: {
            immediate: true,
            deep: true,
            handler() {
                this.syncResultsFromOptions()
            }
        },

        search(value) {
            if (this.disabled) return
            if (this.suppressSearch) {
                this.suppressSearch = false
                return
            }

            this.applyResultsForQuery(value)
        },

        modelValue: {
            immediate: true,
            handler(value) {
                if (!this.multiple) {
                    const hasValidSingleValue =
                        value !== null &&
                        value !== undefined &&
                        value !== ''

                    if (!hasValidSingleValue) {
                        this.selectedItems = []
                        this.hasSingleSelected = false
                        this.clearOnNextType = false
                        this.setSearchWithoutQuery('')
                        this.syncResultsFromOptions()
                        this.highlightedIndex = -1
                        return
                    }

                    this.selectedItems = this.selectedItems.filter(
                        i => i[this.valueField] === value
                    )

                    this.hydrateSingleSelectionFromOptions(value)
                    return
                }

                this.hydrateMultipleSelectionFromOptions()
            }
        },

        results: {
            handler(val) {
                if (!val || val.length === 0) {
                    this.dropdownFixedStyle = null
                    this.unbindPortalReposition()
                    return
                }
                this.bindPortalReposition()
            },
        },
    },

    methods: {
        /** Texto mostrado en badges / input (selección simple). */
        buildLabel(item) {
            const p = item[this.primaryField]
            const sec = this.secondaryField ? item[this.secondaryField] : null
            if (sec != null && sec !== '') {
                return `${p != null ? String(p) : ''} - ${String(sec)}`
            }
            return p != null ? String(p) : ''
        },

        getHeader(item) {
            const v = item[this.primaryField]
            return v != null ? String(v) : ''
        },

        getBodyLines(item) {
            if (!this.secondaryField) return []
            const v = item[this.secondaryField]
            return v != null && v !== '' ? [String(v)] : []
        },

        localFilteredOptions(query) {
            const list = Array.isArray(this.options) ? this.options : []
            const needle = String(query ?? '').trim().toLowerCase()
            if (!needle) {
                return [...list]
            }
            return list.filter(opt => {
                const p = String(opt[this.primaryField] ?? '').toLowerCase()
                const s = this.secondaryField
                    ? String(opt[this.secondaryField] ?? '').toLowerCase()
                    : ''
                return p.includes(needle) || (s && s.includes(needle))
            })
        },

        syncResultsFromOptions() {
            if (this.remote) {
                // El desplegable solo se abre con el campo activo: en remoto el
                // padre también inyecta opciones para resolver la etiqueta de un
                // valor ya guardado, y eso no debe desplegar la lista sola.
                this.results = this.localDropdownActive && Array.isArray(this.options)
                    ? [...this.options]
                    : []
                this.itemRefs = []
                this.highlightedIndex = -1
                this.hydrateRemoteSelectionFromOptions()
                return
            }

            if (this.isSingle && this.hasSingleSelected && this.clearOnNextType) {
                this.maybeHydrateFromOptions()
                return
            }

            if (!this.localDropdownActive) {
                this.results = []
                this.itemRefs = []
                this.highlightedIndex = -1
                this.maybeHydrateFromOptions()
                return
            }

            this.results = this.localFilteredOptions(this.search)
            this.itemRefs = []
            this.highlightedIndex = -1
            this.maybeHydrateFromOptions()
        },

        /**
         * En remoto, resuelve la etiqueta de una selección preexistente cuando
         * el padre inyecta la opción correspondiente (p. ej. al editar un
         * registro que ya trae el id guardado).
         */
        hydrateRemoteSelectionFromOptions() {
            if (this.multiple) {
                this.$nextTick(() => this.hydrateMultipleSelectionFromOptions())
                return
            }
            const v = this.modelValue
            if (v === null || v === undefined || v === '') return
            this.$nextTick(() => this.hydrateSingleSelectionFromOptions(v))
        },

        maybeHydrateFromOptions() {
            if (this.remote) return
            if (this.multiple) {
                this.$nextTick(() => this.hydrateMultipleSelectionFromOptions())
                return
            }
            const v = this.modelValue
            if (v === null || v === undefined || v === '') return
            this.$nextTick(() => this.hydrateSingleSelectionFromOptions(v))
        },

        applyResultsForQuery(query) {
            const q = String(query ?? '')

            if (this.remote) {
                if (q.length < this.minChars) {
                    this.results = []
                    this.itemRefs = []
                    this.highlightedIndex = -1
                    return
                }
                this.itemRefs = []
                this.highlightedIndex = -1
                this.$emit('search', q)
                return
            }

            if (this.minChars > 0 && q.length < this.minChars) {
                this.results = []
                this.itemRefs = []
                this.highlightedIndex = -1
                return
            }

            if (!this.localDropdownActive) {
                this.$emit('search', q)
                return
            }

            this.results = this.localFilteredOptions(q)
            this.itemRefs = []
            this.highlightedIndex = -1
            this.$emit('search', q)
        },

        hydrateSingleSelectionFromOptions(value) {
            if (this.selectedItems.length > 0) return
            const list = Array.isArray(this.options) ? this.options : []
            const found = list.find(o => o[this.valueField] == value)
            if (!found) return
            this.selectedItems = [found]
            this.hasSingleSelected = true
            this.clearOnNextType = true
            this.setSearchWithoutQuery(this.buildLabel(found))
        },

        hydrateMultipleSelectionFromOptions() {
            const values = Array.isArray(this.modelValue) ? this.modelValue : []
            if (values.length === 0) {
                this.selectedItems = []
                return
            }
            const list = Array.isArray(this.options) ? this.options : []
            const existingByValue = new Map(
                this.selectedItems.map((item) => [item[this.valueField], item])
            )
            // Conservar ítems ya seleccionados aunque no estén en `options` (p. ej. tras una nueva búsqueda remota).
            this.selectedItems = values
                .map((v) => list.find((o) => o[this.valueField] == v) ?? existingByValue.get(v))
                .filter(Boolean)
        },

        onInputFocus() {
            if (this.disabled) return
            this.localDropdownActive = true
            if (!this.remote && Array.isArray(this.options) && this.options.length > 0) {
                const hasLockedSingle =
                    this.isSingle && this.hasSingleSelected && this.clearOnNextType

                if (hasLockedSingle && !this.openOnFocusWhenSelected) {
                    return
                }

                // Con valor ya elegido, listar todo (sin filtrar por la etiqueta)
                // para que el usuario pueda reemplazar con un click.
                const query = hasLockedSingle && this.openOnFocusWhenSelected
                    ? ''
                    : this.search

                this.results = this.localFilteredOptions(query)
                this.itemRefs = []
                this.highlightedIndex = -1
            }
        },

        selectItem(item) {
            if (this.disabled) return
            const blockValue = this.getBlockValue(item)
            const value = item[this.valueField]

            if (
                this.multiple &&
                this.selectedItems.some(
                    selected => this.getBlockValue(selected) === blockValue
                )
            ) {
                return
            }

            if (!this.multiple) {
                this.selectedItems = [item]
                this.hasSingleSelected = true
                this.clearOnNextType = true
                this.setSearchWithoutQuery(this.buildLabel(item))
                this.localDropdownActive = false

                this.$emit('update:modelValue', value)
                this.$emit('change-option', item)
                this.results = []
                this.highlightedIndex = -1
                return
            }

            this.selectedItems.push(item)
            const current = Array.isArray(this.modelValue) ? this.modelValue : []
            this.$emit('update:modelValue', [...current, value])
            this.$emit('change-option', item)
            this.setSearchWithoutQuery('')
            this.localDropdownActive = true
            if (!this.remote) {
                this.results = this.localFilteredOptions('')
            } else {
                this.results = []
            }
            this.highlightedIndex = -1
        },

        getBlockValue(item) {
            return item[this.valueField]
        },

        removeItem(blockValue) {
            const field = this.valueField

            const removedItem = this.selectedItems.find(
                item => item[field] === blockValue
            )

            this.selectedItems = this.selectedItems.filter(
                item => item[field] !== blockValue
            )

            const newModelValue = this.selectedItems.map(
                item => item[this.valueField]
            )

            this.$emit('update:modelValue', newModelValue)
            this.$emit('change-option', null, removedItem)
        },

        handleKeydown(e) {
            if (this.disabled) {
                e.preventDefault()
                return
            }
            if (this.isSingle && this.hasSingleSelected && this.clearOnNextType) {
                const controlKeys = [
                    'Shift','Control','Alt','Meta','Tab','Escape',
                    'ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Enter'
                ]

                if (!controlKeys.includes(e.key) && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    this.selectedItems = []
                    this.hasSingleSelected = false
                    this.clearOnNextType = false
                    this.suppressSearch = false
                    this.search = ''
                    this.$emit('update:modelValue', null)
                    this.$emit('change-option', null)
                    if (!this.remote) {
                        this.localDropdownActive = true
                        this.syncResultsFromOptions()
                    }
                }
            }

            if (!this.results.length) return

            if (e.key === 'ArrowDown') {
                e.preventDefault()
                e.stopPropagation()
                this.highlightedIndex =
                    (this.highlightedIndex + 1) % this.results.length
                this.scrollToHighlighted()
            }

            if (e.key === 'ArrowUp') {
                e.preventDefault()
                e.stopPropagation()
                this.highlightedIndex =
                    (this.highlightedIndex - 1 + this.results.length) %
                    this.results.length
                this.scrollToHighlighted()
            }

            if (e.key === 'Enter') {
                e.preventDefault()
                e.stopPropagation()
                const item = this.results[this.highlightedIndex]
                if (item && !this.isDisabled(item)) {
                    this.selectItem(item)
                }
            }

            if (e.key === 'Escape') {
                e.stopPropagation()
                this.results = []
                this.highlightedIndex = -1

                const hasTypedText = String(this.search ?? '').trim().length > 0
                if (!hasTypedText) return

                if (this.multiple) {
                    this.setSearchWithoutQuery('')
                    if (!this.remote) {
                        this.localDropdownActive = false
                        this.$nextTick(() => this.syncResultsFromOptions())
                    }
                    return
                }

                if (!this.hasSelection) {
                    this.setSearchWithoutQuery('')
                    this.$emit('update:modelValue', null)
                    this.$emit('change-option', null)
                }
            }
        },

        handleClickOutside(e) {
            if (this.$el.contains(e.target)) {
                return
            }
            const portal = this.$refs.portalDropdown
            if (portal && typeof portal.contains === 'function' && portal.contains(e.target)) {
                return
            }

            this.localDropdownActive = false
            this.results = []
            this.highlightedIndex = -1

            const hasTypedText = String(this.search ?? '').trim().length > 0

            if (!hasTypedText) return

            if (this.multiple) {
                this.setSearchWithoutQuery('')
                if (!this.remote) {
                    this.$nextTick(() => this.syncResultsFromOptions())
                }
                return
            }

            if (!this.hasSelection) {
                this.setSearchWithoutQuery('')
                this.$emit('update:modelValue', null)
                this.$emit('change-option', null)
            }
        },

        /**
         * Cambia el texto del input sin emitir @search.
         *
         * La bandera solo se consume cuando `search` cambia. Si ya estaba en
         * ese valor, el watch no corre y el siguiente cambio —un pegado, por
         * ejemplo— se tragaba sin buscar.
         */
        setSearchWithoutQuery(value) {
            if (this.search === value) {
                this.suppressSearch = false
                return
            }

            this.suppressSearch = true
            this.search = value
        },

        isDisabled(item) {
            const blockValue = this.getBlockValue(item)

            if (this.multiple) {
                return this.selectedItems.some(
                    selected => this.getBlockValue(selected) === blockValue
                )
            }

            return this.getBlockValue(this.selectedItems[0] ?? {}) === blockValue
        },

        focusInput() {
            this.$refs.input.focus()
        },

        highlightMatch(text) {
            const label = String(text ?? '')
            const q = String(this.search ?? '').trim()

            if (!q) return label

            const escaped = q.replace(/[-/\\^$*+?.()|[\]{}]/g, '\\$&')
            const regex = new RegExp(`(${escaped})`, 'ig')

            return label.replace(regex, '<span class="autocomplete-highlight">$1</span>')
        },

        setItemRef(el, index) {
            if (el) {
                this.itemRefs[index] = el
            }
        },

        scrollToHighlighted() {
            this.$nextTick(() => {
                const el = this.itemRefs[this.highlightedIndex]
                if (!el) return

                el.scrollIntoView({
                    block: 'nearest'
                })
            })
        },

        positionDropdown() {
            const wrap = this.$refs.inputWrap
            if (!wrap || !this.results.length) {
                this.dropdownFixedStyle = null
                return
            }
            const r = wrap.getBoundingClientRect()
            const gap = 4
            const maxH = Math.min(308, Math.max(120, window.innerHeight - r.bottom - gap - 12))
            const width = Math.max(r.width, 200)
            this.dropdownFixedStyle = {
                position: 'fixed',
                top: `${r.bottom + gap}px`,
                left: `${r.left}px`,
                width: `${width}px`,
                maxHeight: `${maxH}px`,
                overflowY: 'auto',
                zIndex: 1070,
                boxSizing: 'border-box',
            }
        },

        onPortalRepositionScroll() {
            if (this.results.length) {
                this.positionDropdown()
            }
        },

        bindPortalReposition() {
            if (!this.portalListenersBound) {
                this.portalListenersBound = true
                window.addEventListener('scroll', this.onPortalRepositionScroll, true)
                window.addEventListener('resize', this.positionDropdown)
            }
            this.$nextTick(() => this.positionDropdown())
        },

        unbindPortalReposition() {
            if (!this.portalListenersBound) {
                return
            }
            this.portalListenersBound = false
            window.removeEventListener('scroll', this.onPortalRepositionScroll, true)
            window.removeEventListener('resize', this.positionDropdown)
        },
    },
    mounted() {
        document.addEventListener('mousedown', this.handleClickOutside)
    },

    beforeUnmount() {
        document.removeEventListener('mousedown', this.handleClickOutside)
        this.unbindPortalReposition()
    }
}
</script>

<template>
    <div class="autocomplete position-relative">
        <div
            ref="inputWrap"
            class="autocomplete-input-wrap d-flex flex-wrap align-items-center gap-1"
            :class="{
                'autocomplete-disabled': disabled,
                'autocomplete-input-wrap--validation-error': showValidationError,
            }"
            @click="!disabled && focusInput()"
        >
            <span
                v-if="multiple"
                v-for="item in selectedItems"
                :key="getBlockValue(item)"
                class="badge bg-primary d-flex align-items-center"
            >
                {{ buildLabel(item) }}
                <span
                    class="ms-2 cursor-pointer"
                    @click.stop="removeItem(getBlockValue(item))"
                >
                    ✕
                </span>
            </span>

            <input
                :disabled="disabled"
                ref="input"
                v-model="search"
                @focus="onInputFocus"
                @keydown="handleKeydown"
                class="autocomplete-input-inner"
                :placeholder="placeholder"
            />
        </div>

        <Teleport to="body">
            <ul
                v-if="results.length && dropdownFixedStyle"
                ref="portalDropdown"
                class="list-group autocomplete-dropdown autocomplete-dropdown--portal"
                :style="dropdownFixedStyle"
            >
                <li
                    v-for="(item, index) in results"
                    :key="getBlockValue(item)"
                    :ref="el => setItemRef(el, index)"
                    class="list-group-item autocomplete-item"
                    :class="{
                        active: index === highlightedIndex,
                        disabled: isDisabled(item)
                    }"
                    @click="!isDisabled(item) && selectItem(item)"
                >
                    <slot
                        name="option"
                        :item="item"
                        :highlight="highlightMatch"
                    >
                        <div class="fw-semibold">
                            <span
                                v-html="highlightMatch(getHeader(item))"
                            ></span>
                        </div>

                        <div
                            v-for="(line, i) in getBodyLines(item)"
                            :key="i"
                            class="autocomplete-body-line"
                            v-html="highlightMatch(line)"
                        ></div>
                    </slot>
                </li>
            </ul>
        </Teleport>
    </div>
</template>

<style scoped>
    .autocomplete {
        width: 100%;
    }
    .autocomplete-input-wrap {
        min-height: 38px;
        padding: 0.25rem 0.5rem;
        border: 1px solid var(--vz-input-border-custom, #ced4da);
        border-radius: var(--vz-border-radius, 0.25rem);
        background-color: var(--vz-secondary-bg, #fff);
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }

    .autocomplete-input-wrap:focus-within {
        border-color: var(--vz-input-focus-border-color, #c7ddff);
    }

    .autocomplete-input-wrap--validation-error,
    .autocomplete-input-wrap--validation-error:focus-within {
        border-color: var(--vz-danger, #dc3545) !important;
        box-shadow: none !important;
    }

    .autocomplete-input-inner {
        flex: 1 1 auto;
        min-width: 80px;
        border: none !important;
        outline: none !important;
        background: transparent !important;
        box-shadow: none !important;
        padding: 0.125rem 0;
        font-size: inherit;
        line-height: 1.5;
    }

    .autocomplete-input-inner::placeholder {
        color: var(--vz-secondary-color, #6c757d);
    }

    .autocomplete-disabled {
        background-color: var(--vz-light, #f1f5f9);
        cursor: not-allowed;
    }

    .autocomplete-disabled input {
        cursor: not-allowed;
    }

    .autocomplete-dropdown {
        max-height: 308px;
        overflow-y: auto;
        border-radius: var(--vz-border-radius, 0.25rem);
        border: 1px solid var(--vz-border-color, #bcbcbc);
        background-color: var(--vz-secondary-bg, #fff);
        z-index: 1000;
    }

    .autocomplete-dropdown--portal {
        margin-top: 0;
        box-shadow: var(--vz-box-shadow-lg, 0 10px 40px rgba(15, 23, 42, 0.14));
    }

    .autocomplete-dropdown::-webkit-scrollbar {
        width: 6px;
    }

    .autocomplete-dropdown::-webkit-scrollbar-thumb {
        background-color: var(--vz-border-color, #cbd5e1);
        border-radius: 4px;
    }

    .autocomplete-dropdown::-webkit-scrollbar-thumb:hover {
        background-color: var(--vz-secondary-color, #94a3b8);
    }

    .autocomplete-item {
        color: var(--vz-secondary-color, #6c757dd7);
        padding: 5px 14px;
        cursor: pointer;
        border: none;
        font-size: 0.95rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .autocomplete-item:hover {
        background-color: var(--vz-light, #f1f5f9);
    }
    .autocomplete-item.active {
        background-color: rgba(var(--vz-primary-rgb), 0.05);
        color: var(--vz-secondary-color, gray);
    }

    .autocomplete-item.disabled {
        opacity: 0.45;
        cursor: not-allowed;
        background-color: var(--vz-secondary-bg, #fff);
    }

    .autocomplete-item.disabled:hover {
        background-color: var(--vz-secondary-bg, #fff);
    }

    :deep(.autocomplete-highlight) {
        font-weight: 600;
        color: var(--vz-primary);
    }

    .autocomplete-item.active :deep(.autocomplete-highlight) {
        color: var(--vz-primary);
        text-decoration: underline;
    }

    .autocomplete-item div:first-child {
        font-size: 0.95rem;
    }

    .autocomplete-item .text-muted {
        line-height: 1.2;
    }

    .autocomplete-item.active .autocomplete-body-line {
        color: var(--vz-secondary-color, gray);
    }

    .autocomplete-item.active .autocomplete-body-line :deep(.autocomplete-highlight) {
        color: var(--vz-white, #ffffff);
        font-weight: 700;
    }

    .autocomplete-body-line {
        color: var(--vz-secondary-color, #6b7280);
        font-size: 0.8rem;
        line-height: 1.25;
    }
</style>
