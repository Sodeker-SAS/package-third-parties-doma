<script>
    import AutocompleteInput from './AutocompleteInput.vue';
    import { useFetchPetition } from '../../composables/useFetchPetition.js';

    const { fetchPetition } = useFetchPetition();

    /** Espera tras la última tecla antes de consultar, como en el formulario de Iris. */
    const DEBOUNCE_MS = 300;

    /**
     * Selector con búsqueda en el servidor, sobre el autocompletar de DOMA
     * (`AutocompleteInput`). No muestra opciones hasta que se escriben `minChars`
     * caracteres; entonces consulta `url?q=` y lista lo que coincide, con
     * `primaryField` arriba y `secondaryField` debajo.
     *
     * `selected` es la opción elegida (`v-model:selected`): con ella se pinta la
     * etiqueta de un valor guardado sin volver a consultar.
     */
    export default {
        name: 'RemoteAutocompleteField',
        components: { AutocompleteInput },
        emits: ['update:modelValue', 'update:selected', 'change'],
        props: {
            modelValue: { type: [String, Number], default: '' },
            selected: { type: Object, default: null },
            /** Ruta de búsqueda; responde `{ data: [...] }`. */
            url: { type: String, default: null },
            valueField: { type: String, default: 'id' },
            primaryField: { type: String, default: 'name' },
            secondaryField: { type: String, default: 'identification' },
            minChars: { type: Number, default: 2 },
            placeholder: { type: String, default: 'Seleccione...' },
            disabled: { type: Boolean, default: false },
            invalid: { type: Boolean, default: false },
        },
        data() {
            return { results: [], timer: null, requestId: 0 };
        },
        computed: {
            value() {
                return this.modelValue === '' || this.modelValue === undefined ? null : this.modelValue;
            },
            /** Lo último que devolvió la búsqueda, más la opción elegida para que su etiqueta se siga viendo. */
            options() {
                const current = this.selected;
                if (!current || this.value === null || String(current[this.valueField]) !== String(this.value)) return this.results;
                return this.results.some((option) => String(option[this.valueField]) === String(this.value)) ? this.results : [current, ...this.results];
            },
        },
        beforeUnmount() {
            clearTimeout(this.timer);
        },
        methods: {
            onSearch(query) {
                const term = String(query ?? '').trim();
                clearTimeout(this.timer);
                if (!this.url || term.length < this.minChars) {
                    this.results = [];
                    return;
                }
                this.timer = setTimeout(() => this.search(term), DEBOUNCE_MS);
            },
            async search(term) {
                const current = ++this.requestId;
                const separator = this.url.includes('?') ? '&' : '?';
                const response = await fetchPetition(`${this.url}${separator}q=${encodeURIComponent(term)}`);
                if (current !== this.requestId) return;
                this.results = response.ok && Array.isArray(response.data?.data) ? response.data.data : [];
            },
            onUpdate(value) {
                if (value !== null && value !== undefined && value !== '') {
                    this.$emit('update:modelValue', value);
                    return;
                }
                this.$emit('update:modelValue', '');
                this.$emit('update:selected', null);
                this.$emit('change', null);
            },
            onChangeOption(item) {
                this.$emit('update:selected', item);
                this.$emit('change', item);
            },
        },
    };
</script>

<template>
    <AutocompleteInput
        :model-value="value"
        :options="options"
        :value-field="valueField"
        :primary-field="primaryField"
        :secondary-field="secondaryField"
        :multiple="false"
        :remote="true"
        :min-chars="minChars"
        :placeholder="placeholder"
        :disabled="disabled"
        :show-validation-error="invalid"
        @update:model-value="onUpdate"
        @change-option="onChangeOption"
        @search="onSearch"
    />
</template>
