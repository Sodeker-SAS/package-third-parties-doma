<script>
    import { useFetchPetition } from '../../composables/useFetchPetition.js';

    const { fetchPetition } = useFetchPetition();

    /** Espera tras la última tecla antes de consultar, como en los demás buscadores. */
    const DEBOUNCE_MS = 300;

    /**
     * Número de identificación con sugerencias de terceros que ya existen. Con
     * `url`, al digitar `minChars` caracteres consulta `url?q=` y lista los que
     * coinciden; elegir uno emite `select` con la sugerencia para que la página
     * llene el formulario con sus datos. Sin `url` es un campo de texto normal.
     *
     * Una sugerencia con `inModule` ya está en el módulo: se ve deshabilitada con
     * `inModuleLabel`.
     */
    export default {
        name: 'IdentificationNumberInput',
        inheritAttrs: false,
        emits: ['update:modelValue', 'input', 'select'],
        props: {
            modelValue: { type: [String, Number], default: '' },
            /** Ruta de sugerencias; responde `{ data: [{ uuid, fullName, identificationNumber, types, inModule? }] }`. */
            url: { type: String, default: '' },
            minChars: { type: Number, default: 3 },
            inModuleLabel: { type: String, default: 'Ya está en el módulo' },
            disabled: { type: Boolean, default: false },
        },
        data() {
            return {
                results: [],
                open: false,
                highlighted: -1,
                timer: null,
                requestId: 0,
            };
        },
        beforeUnmount() {
            clearTimeout(this.timer);
        },
        methods: {
            onInput(event) {
                this.$emit('update:modelValue', event.target.value);
                this.$emit('input', event);
                this.schedule();
            },
            /** Consulta con el valor ya saneado por la página (se lee al vencer la espera). */
            schedule() {
                clearTimeout(this.timer);
                if (!this.url) return;
                this.timer = setTimeout(() => {
                    const term = String(this.modelValue ?? '').trim();
                    if (term.length < this.minChars) {
                        this.close();
                        return;
                    }
                    this.search(term);
                }, DEBOUNCE_MS);
            },
            async search(term) {
                const current = ++this.requestId;
                const separator = this.url.includes('?') ? '&' : '?';
                const response = await fetchPetition(`${this.url}${separator}q=${encodeURIComponent(term)}`);
                if (current !== this.requestId) return;
                this.results = response.ok && Array.isArray(response.data?.data) ? response.data.data : [];
                this.highlighted = this.results.findIndex((item) => !item.inModule);
                this.open = this.results.length > 0;
            },
            close() {
                ++this.requestId;
                this.open = false;
                this.results = [];
                this.highlighted = -1;
            },
            choose(item) {
                if (!item || item.inModule) return;
                this.close();
                this.$emit('select', item);
            },
            move(step) {
                if (!this.open) return;
                const total = this.results.length;
                let index = this.highlighted;
                for (let i = 0; i < total; i++) {
                    index = (index + step + total) % total;
                    if (!this.results[index].inModule) {
                        this.highlighted = index;
                        return;
                    }
                }
            },
            onKeydown(event) {
                if (!this.open) return;
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    this.move(event.key === 'ArrowDown' ? 1 : -1);
                } else if (event.key === 'Enter') {
                    event.preventDefault();
                    this.choose(this.results[this.highlighted]);
                } else if (event.key === 'Escape') {
                    this.close();
                }
            },
            typesLabel(item) {
                const types = Array.isArray(item.types) ? item.types : [];
                return types.length ? types.join(', ') : 'Tercero Base';
            },
        },
    };
</script>

<template>
    <div class="position-relative">
        <input
            v-bind="$attrs"
            :value="modelValue"
            type="text"
            class="form-control"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            :aria-expanded="open ? 'true' : 'false'"
            :disabled="disabled"
            @input="onInput"
            @keydown="onKeydown"
            @blur="close"
        >
        <div v-if="open && !disabled" class="dropdown-menu show w-100 p-0 shadow identification-number-input__menu" role="listbox">
            <p class="text-muted fs-12 px-3 pt-2 pb-1 mb-0">Terceros registrados</p>
            <button
                v-for="(item, index) in results"
                :key="item.uuid"
                type="button"
                class="dropdown-item d-flex align-items-start justify-content-between gap-2 py-2"
                :class="{ active: index === highlighted }"
                :disabled="item.inModule"
                role="option"
                :aria-selected="index === highlighted ? 'true' : 'false'"
                @mousedown.prevent="choose(item)"
                @mouseenter="!item.inModule && (highlighted = index)"
            >
                <span class="text-truncate">
                    <span class="d-block fw-medium text-truncate">{{ item.fullName || item.searchName || 'Sin nombre' }}</span>
                    <span class="d-block fs-12 text-truncate" :class="index === highlighted ? 'opacity-75' : 'text-muted'">
                        {{ item.identificationNumber }} · {{ typesLabel(item) }}
                    </span>
                </span>
                <span v-if="item.inModule" class="badge bg-light text-muted flex-shrink-0">{{ inModuleLabel }}</span>
            </button>
        </div>
    </div>
</template>

<style scoped>
.identification-number-input__menu {
    max-height: 18rem;
    overflow-y: auto;
}
</style>
