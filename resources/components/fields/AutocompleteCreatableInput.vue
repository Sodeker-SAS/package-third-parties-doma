<script>
import { useFetchPetition } from '../../composables/useFetchPetition.js'

const { fetchPetition } = useFetchPetition()

/**
 * Autocomplete GENÉRICO con opción de "crear nuevo".
 *
 * El usuario digita y se listan en tiempo real las coincidencias del `searchUrl`;
 * si lo digitado no coincide exactamente con ningún registro, se recomienda
 * crearlo. El v-model es un objeto:
 *   existente => { id: 5,    label: 'a@b.com', isNew: false, inactive: false }
 *   nuevo     => { id: null, label: 'a@b.com', isNew: true,  inactive: false }
 *
 * No está amarrado a emails: labelField/valueField/inactiveField lo hacen
 * aplicable a cualquier maestra con un endpoint de búsqueda { data: [...] }.
 */
export default {
    name: 'AutocompleteCreatableInput',

    props: {
        modelValue: { type: Object, default: null }, // { id, label, isNew, inactive }
        searchUrl: { type: String, required: true },
        placeholder: { type: String, default: 'Buscar...' },
        minChars: { type: Number, default: 2 },
        limit: { type: Number, default: 8 },
        labelField: { type: String, default: 'description' },
        valueField: { type: String, default: 'id' },
        // Campo/valor que marca un registro como inactivo (visual distinto + aviso).
        inactiveField: { type: String, default: null },
        inactiveValue: { type: [String, Number], default: '0' },
        inactiveHint: { type: String, default: 'Este registro está inactivo; se activará al guardar.' },
        allowCreate: { type: Boolean, default: true },
        // Transforma lo digitado en el valor a recomendar (por ejemplo completar
        // un correo a un formato válido). Si devuelve null no se recomienda nada.
        suggestValue: { type: Function, default: null },
        newBadgeText: { type: String, default: 'Nuevo' },
        disabled: { type: Boolean, default: false },
        hasError: { type: Boolean, default: false },
    },

    emits: ['update:modelValue', 'change-option'],

    data() {
        return {
            /**
             * Nombre propio y al azar: Chrome ignora `autocomplete="off"` cuando el
             * campo le parece de contacto (nombre «email», placeholder con «@»…) y
             * ofrece los correos guardados del usuario encima de las sugerencias.
             * Sin un nombre que reconozca, no lo autocompleta.
             */
            fieldName: `creatable-${Math.random().toString(36).slice(2, 10)}`,
            search: '',
            results: [],
            loading: false,
            open: false,
            highlightedIndex: -1,
            debounceTimer: null,
            suppressSearch: false,
        }
    },

    computed: {
        typedText() {
            return String(this.search ?? '').trim()
        },
        // Valor recomendado a crear: lo digitado transformado por suggestValue
        // (si se definió). null => no hay recomendación lógica que ofrecer.
        suggestedText() {
            if (this.typedText === '') return null
            if (!this.suggestValue) return this.typedText
            const suggested = this.suggestValue(this.typedText)
            return suggested === null || suggested === undefined || suggested === '' ? null : String(suggested)
        },
        // Recomendación "crear nuevo" solo si hay valor recomendable y no
        // coincide EXACTO (normalizado) con ninguna coincidencia existente.
        showCreateOption() {
            if (!this.allowCreate || this.typedText.length < this.minChars) return false
            if (this.suggestedText === null) return false
            const normalized = this.suggestedText.toLowerCase()
            return !this.results.some(
                (row) => String(row[this.labelField] ?? '').trim().toLowerCase() === normalized
            )
        },
        // Opciones navegables: coincidencias + (opcional) la de crear al final.
        optionsCount() {
            return this.results.length + (this.showCreateOption ? 1 : 0)
        },
        selectedIsNew() {
            return !!this.modelValue?.isNew
        },
        selectedIsInactive() {
            return !!this.modelValue?.inactive
        },
    },

    watch: {
        search(value) {
            if (this.disabled) return
            if (this.suppressSearch) {
                this.suppressSearch = false
                return
            }

            // Escribir invalida la selección previa.
            if (this.modelValue) {
                this.$emit('update:modelValue', null)
                this.$emit('change-option', null)
            }

            clearTimeout(this.debounceTimer)
            const term = String(value ?? '').trim()
            if (term.length < this.minChars) {
                this.results = []
                this.open = false
                return
            }
            this.debounceTimer = setTimeout(() => this.searchRequest(term), 300)
        },

        modelValue: {
            immediate: true,
            handler(value) {
                // Sincroniza el input cuando el padre asigna/precarga una selección.
                if (value && value.label && value.label !== this.search) {
                    this.suppressSearch = true
                    this.search = value.label
                    this.open = false
                    this.results = []
                }
            },
        },
    },

    methods: {
        async searchRequest(term) {
            this.loading = true
            try {
                const separator = this.searchUrl.includes('?') ? '&' : '?'
                const response = await fetchPetition(`${this.searchUrl}${separator}q=${encodeURIComponent(term)}&limit=${this.limit}`)
                this.results = response.ok ? (response.data?.data ?? []) : []
                this.open = true
                this.highlightedIndex = -1
            } catch (e) {
                console.error(e)
                this.results = []
            } finally {
                this.loading = false
            }
        },

        isInactive(row) {
            if (!this.inactiveField) return false
            return String(row[this.inactiveField] ?? '') === String(this.inactiveValue)
        },

        selectExisting(row) {
            if (this.disabled) return
            const value = {
                id: row[this.valueField],
                label: String(row[this.labelField] ?? ''),
                isNew: false,
                inactive: this.isInactive(row),
            }
            this.applySelection(value, row)
        },

        selectNew() {
            if (this.disabled || !this.showCreateOption) return
            const value = {
                id: null,
                label: this.suggestedText,
                isNew: true,
                inactive: false,
            }
            this.applySelection(value, null)
        },

        applySelection(value, row) {
            this.suppressSearch = true
            this.search = value.label
            this.results = []
            this.open = false
            this.highlightedIndex = -1
            this.$emit('update:modelValue', value)
            this.$emit('change-option', row)
        },

        handleKeydown(e) {
            if (this.disabled) return
            if (!this.open || this.optionsCount === 0) {
                if (e.key === 'Enter') e.preventDefault()
                return
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault()
                this.highlightedIndex = (this.highlightedIndex + 1) % this.optionsCount
            } else if (e.key === 'ArrowUp') {
                e.preventDefault()
                this.highlightedIndex = (this.highlightedIndex - 1 + this.optionsCount) % this.optionsCount
            } else if (e.key === 'Enter') {
                e.preventDefault()
                if (this.highlightedIndex < 0) return
                if (this.highlightedIndex < this.results.length) {
                    this.selectExisting(this.results[this.highlightedIndex])
                } else {
                    this.selectNew()
                }
            } else if (e.key === 'Escape') {
                e.stopPropagation()
                this.open = false
                this.highlightedIndex = -1
            }
        },

        handleClickOutside(e) {
            if (this.$el.contains(e.target)) return
            this.open = false
            this.highlightedIndex = -1
            // Texto digitado sin selección => se limpia (no hay valor a medias).
            if (!this.modelValue && this.typedText !== '') {
                this.suppressSearch = true
                this.search = ''
            }
        },
    },

    mounted() {
        document.addEventListener('mousedown', this.handleClickOutside)
    },

    beforeUnmount() {
        document.removeEventListener('mousedown', this.handleClickOutside)
        clearTimeout(this.debounceTimer)
    },
}
</script>

<template>
    <div class="creatable-autocomplete position-relative">
        <div class="position-relative">
            <input
                ref="input"
                v-model="search"
                type="text"
                class="form-control"
                :class="{ 'form-control--validation-error': hasError }"
                :placeholder="placeholder"
                :disabled="disabled"
                :name="fieldName"
                autocomplete="off"
                autocorrect="off"
                autocapitalize="off"
                spellcheck="false"
                data-lpignore="true"
                data-1p-ignore
                data-form-type="other"
                role="combobox"
                aria-autocomplete="list"
                :aria-expanded="open && optionsCount > 0 ? 'true' : 'false'"
                @keydown="handleKeydown"
            />
            <span
                v-if="selectedIsNew"
                class="badge bg-success-subtle text-success creatable-badge"
            >{{ newBadgeText }}</span>
        </div>

        <!-- Aviso: el registro seleccionado está inactivo y se activará al usarlo -->
        <small v-if="selectedIsInactive" class="text-danger d-block mt-1">
            <i class="ri-error-warning-line me-1"></i>{{ inactiveHint }}
        </small>

        <ul v-if="open && optionsCount > 0" class="list-group creatable-dropdown">
            <li
                v-for="(row, index) in results"
                :key="row[valueField]"
                class="list-group-item creatable-item"
                :class="{
                    active: index === highlightedIndex,
                    'creatable-item--inactive': isInactive(row),
                }"
                @mousedown.prevent="selectExisting(row)"
            >
                <div class="d-flex align-items-center flex-grow-1 min-w-0">
                    <!-- Visual opcional antes de la opción (avatar, ícono, etc.).
                         Si el consumidor no pasa el slot, no se renderiza nada. -->
                    <slot name="option-leading" :row="row"></slot>
                    <span class="text-truncate">{{ row[labelField] }}</span>
                </div>
                <span v-if="isInactive(row)" class="badge bg-danger-subtle text-danger ms-2 flex-shrink-0">Inactivo</span>
            </li>

            <li
                v-if="showCreateOption"
                class="list-group-item creatable-item creatable-item--new"
                :class="{ active: highlightedIndex === results.length }"
                @mousedown.prevent="selectNew()"
            >
                <i class="ri-add-circle-line me-1"></i>
                <strong>{{ suggestedText }}</strong>
                <span class="badge bg-success-subtle text-success ms-2">{{ newBadgeText }}</span>
            </li>
        </ul>
    </div>
</template>

<style scoped>
.creatable-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1060;
    max-height: 240px;
    overflow-y: auto;
    margin-top: 2px;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.12);
    background: #fff;
}

.creatable-item {
    cursor: pointer;
    padding: 6px 12px;
    font-size: 0.9rem;
    border: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.creatable-item:hover,
.creatable-item.active {
    background-color: rgba(var(--vz-primary-rgb), 0.08);
}

/* Registro inactivo: se distingue con rojo suave */
.creatable-item--inactive {
    background-color: rgba(var(--vz-danger-rgb), 0.06);
    color: var(--vz-danger);
}

.creatable-item--inactive:hover,
.creatable-item--inactive.active {
    background-color: rgba(var(--vz-danger-rgb), 0.12);
}

.creatable-item--new {
    color: var(--vz-primary);
    justify-content: flex-start;
    border-top: 1px dashed #ced4da;
}

.creatable-badge {
    position: absolute;
    top: 50%;
    right: 10px;
    transform: translateY(-50%);
    pointer-events: none;
}

.min-w-0 {
    min-width: 0;
}
</style>
