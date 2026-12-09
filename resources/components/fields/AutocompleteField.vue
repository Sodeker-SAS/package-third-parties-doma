<script>
    import { useFetchPetition } from '../../composables/useFetchPetition.js';

    const { fetchPetition } = useFetchPetition();

    /**
     * Autocompletar de DOMA con búsqueda en el servidor (`url?search=`): un campo
     * como los demás del formulario, con lupa, la opción elegida dentro del campo,
     * botón para quitarla y la lista debajo con el texto buscado resaltado. Se
     * maneja con el teclado (flechas, Enter y Esc).
     *
     * El servidor responde `{ data: [{ <valueField>, description, detail? }] }`.
     * `label` es el texto de la opción guardada (`v-model:label`).
     */
    export default {
        name: 'AutocompleteField',
        emits: ['update:modelValue', 'update:label', 'change'],
        props: {
            modelValue: { type: [String, Number], default: '' },
            label: { type: String, default: '' },
            url: { type: String, default: null },
            valueField: { type: String, default: 'id' },
            textField: { type: String, default: 'description' },
            /** Segunda línea opcional de cada opción. */
            detailField: { type: String, default: null },
            placeholder: { type: String, default: 'Escriba para buscar...' },
            disabled: { type: Boolean, default: false },
            invalid: { type: Boolean, default: false },
            id: { type: String, default: undefined },
        },
        data() {
            return {
                term: '',
                open: false,
                focused: false,
                results: [],
                searching: false,
                highlighted: -1,
                timer: null,
                position: null,
                requestId: 0,
            };
        },
        computed: {
            hasValue() {
                return this.modelValue !== '' && this.modelValue !== null && this.modelValue !== undefined;
            },
            displayValue() {
                if (this.focused) return this.term;
                return this.hasValue ? (this.label || String(this.modelValue)) : '';
            },
            showList() {
                return this.open && this.position !== null && (this.searching || this.results.length > 0 || this.term.trim() !== '');
            },
        },
        beforeUnmount() {
            clearTimeout(this.timer);
            window.removeEventListener('scroll', this.reposition, true);
            window.removeEventListener('resize', this.reposition);
        },
        methods: {
            onFocus() {
                if (this.disabled) return;
                this.focused = true;
                this.term = '';
                this.openList();
                this.search();
            },
            onInput(event) {
                this.term = event.target.value;
                this.openList();
                clearTimeout(this.timer);
                this.timer = setTimeout(this.search, 250);
            },
            openList() {
                this.open = true;
                this.reposition();
                window.addEventListener('scroll', this.reposition, true);
                window.addEventListener('resize', this.reposition);
            },
            closeList() {
                this.open = false;
                this.highlighted = -1;
                window.removeEventListener('scroll', this.reposition, true);
                window.removeEventListener('resize', this.reposition);
            },
            reposition() {
                const rect = this.$refs.control?.getBoundingClientRect();
                if (!rect) return;
                this.position = { top: `${rect.bottom + 4}px`, left: `${rect.left}px`, width: `${rect.width}px` };
            },
            async search() {
                if (!this.url) return;
                const current = ++this.requestId;
                this.searching = true;
                const separator = this.url.includes('?') ? '&' : '?';
                const response = await fetchPetition(`${this.url}${separator}search=${encodeURIComponent(this.term.trim())}`);
                if (current !== this.requestId) return;
                this.results = response.ok ? (response.data?.data ?? []) : [];
                this.highlighted = this.results.length ? 0 : -1;
                this.searching = false;
            },
            onKeydown(event) {
                if (!this.open && ['ArrowDown', 'ArrowUp'].includes(event.key)) this.openList();
                if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    this.highlighted = Math.min(this.results.length - 1, this.highlighted + 1);
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    this.highlighted = Math.max(0, this.highlighted - 1);
                } else if (event.key === 'Enter' && this.open && this.results[this.highlighted]) {
                    event.preventDefault();
                    this.pick(this.results[this.highlighted]);
                } else if (event.key === 'Escape') {
                    this.closeList();
                    this.$refs.input?.blur();
                }
            },
            pick(item) {
                this.$emit('update:modelValue', item[this.valueField]);
                this.$emit('update:label', item[this.textField]);
                this.$emit('change', item);
                this.term = '';
                this.closeList();
                this.$refs.input?.blur();
            },
            clear() {
                this.$emit('update:modelValue', '');
                this.$emit('update:label', '');
                this.$emit('change', null);
            },
            onBlur() {
                setTimeout(() => {
                    this.focused = false;
                    this.term = '';
                    this.closeList();
                }, 150);
            },
            /** Texto con la parte buscada en negrilla, sin HTML del servidor. */
            parts(text) {
                const value = String(text ?? '');
                const term = this.term.trim();
                if (!term) return [{ text: value, match: false }];
                const index = value.toLowerCase().indexOf(term.toLowerCase());
                if (index < 0) return [{ text: value, match: false }];
                return [
                    { text: value.slice(0, index), match: false },
                    { text: value.slice(index, index + term.length), match: true },
                    { text: value.slice(index + term.length), match: false },
                ];
            },
        },
    };
</script>

<template>
    <div ref="control" class="autocomplete-field position-relative">
        <i class="ri-search-line autocomplete-field__search text-muted" aria-hidden="true"></i>
        <input
            :id="id"
            ref="input"
            type="text"
            class="form-control autocomplete-field__input"
            :class="{ 'form-control--validation-error': invalid, 'autocomplete-field__input--clearable': hasValue && !disabled }"
            :value="displayValue"
            :placeholder="hasValue ? (label || String(modelValue)) : placeholder"
            :disabled="disabled"
            autocomplete="off"
            role="combobox"
            :aria-expanded="showList ? 'true' : 'false'"
            @focus="onFocus"
            @input="onInput"
            @keydown="onKeydown"
            @blur="onBlur"
        >
        <button
            v-if="hasValue && !disabled"
            type="button"
            class="btn btn-link btn-sm text-muted autocomplete-field__clear p-0"
            title="Quitar"
            aria-label="Quitar"
            @mousedown.prevent="clear"
        ><i class="ri-close-circle-fill fs-16"></i></button>

        <Teleport to="body">
            <div v-if="showList" class="autocomplete-field__menu card shadow-lg mb-0" :style="position" role="listbox">
                <div v-if="searching && !results.length" class="px-3 py-2 text-muted fs-13">
                    <span class="spinner-border spinner-border-sm me-2" role="status"></span>Buscando...
                </div>
                <div v-else-if="!results.length" class="px-3 py-2 text-muted fs-13">Sin resultados.</div>
                <a
                    v-for="(item, index) in results"
                    :key="item[valueField]"
                    href="#"
                    class="autocomplete-field__option d-block px-3 py-2 text-reset text-decoration-none"
                    :class="{ 'autocomplete-field__option--active': index === highlighted }"
                    role="option"
                    :aria-selected="index === highlighted ? 'true' : 'false'"
                    @mouseenter="highlighted = index"
                    @mousedown.prevent="pick(item)"
                >
                    <span class="d-block fs-13">
                        <template v-for="(part, key) in parts(item[textField])" :key="key">
                            <strong v-if="part.match" class="text-primary">{{ part.text }}</strong>
                            <template v-else>{{ part.text }}</template>
                        </template>
                    </span>
                    <span v-if="detailField && item[detailField]" class="d-block fs-12 text-muted">{{ item[detailField] }}</span>
                </a>
            </div>
        </Teleport>
    </div>
</template>

<style scoped>
.autocomplete-field__search {
    position: absolute;
    top: 50%;
    left: 0.75rem;
    transform: translateY(-50%);
    pointer-events: none;
}

.autocomplete-field__input {
    padding-left: 2.25rem;
    text-overflow: ellipsis;
}

.autocomplete-field__input--clearable {
    padding-right: 2.25rem;
}

.autocomplete-field__clear {
    position: absolute;
    top: 50%;
    right: 0.6rem;
    transform: translateY(-50%);
    line-height: 1;
}

.autocomplete-field__clear:hover {
    color: var(--vz-danger) !important;
}

.autocomplete-field__menu {
    position: fixed;
    z-index: 1090;
    max-height: 18rem;
    overflow-y: auto;
    border: 1px solid var(--vz-border-color);
    border-radius: var(--vz-border-radius, 0.25rem);
}

.autocomplete-field__option--active,
.autocomplete-field__option:hover {
    background-color: var(--vz-tertiary-bg, var(--vz-light));
}
</style>
