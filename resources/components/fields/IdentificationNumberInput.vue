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
        <div v-if="open && !disabled" class="identification-number-input__menu" role="listbox" aria-label="Terceros registrados">
            <div class="identification-number-input__header">Terceros registrados</div>
            <ul>
                <li
                    v-for="(item, index) in results"
                    :key="item.uuid"
                    class="identification-number-input__option"
                    :class="{ 'identification-number-input__option--focused': index === highlighted, 'identification-number-input__option--disabled': item.inModule }"
                    role="option"
                    :aria-selected="index === highlighted ? 'true' : 'false'"
                    :aria-disabled="item.inModule ? 'true' : undefined"
                    @mousedown.prevent="choose(item)"
                    @mouseenter="!item.inModule && (highlighted = index)"
                >
                    <div class="flex-grow-1 identification-number-input__text">
                        <div class="lh-sm text-truncate fs-12 identification-number-input__name">{{ item.fullName || item.searchName || 'Sin nombre' }}</div>
                        <div class="lh-sm text-truncate fs-12 text-muted">{{ item.identificationNumber }} · {{ typesLabel(item) }}</div>
                    </div>
                    <span v-if="item.inModule" class="badge bg-light text-muted flex-shrink-0">{{ inModuleLabel }}</span>
                </li>
            </ul>
        </div>
    </div>
</template>

<style scoped>
/* Lista compacta, como los desplegables de selección de Iris (p. ej. las celdas de comisiones). */
.identification-number-input__menu {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    z-index: 1000;
    margin-top: 2px;
    background-color: var(--vz-dropdown-bg, var(--vz-card-bg));
    border: 1px solid var(--vz-border-color);
    border-radius: 2px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
}

.identification-number-input__header {
    padding: 6px 8px;
    font-size: 12px;
    color: var(--vz-secondary-color);
    border-bottom: 1px solid var(--vz-border-color);
}

.identification-number-input__menu ul {
    list-style: none;
    margin: 0;
    padding: 0;
    max-height: 180px;
    overflow-y: auto;
}

.identification-number-input__option {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 6px 8px;
    cursor: pointer;
}

.identification-number-input__option--focused {
    background-color: var(--vz-tertiary-bg, var(--vz-light));
}

.identification-number-input__option--disabled {
    cursor: default;
    opacity: 0.65;
}

.identification-number-input__text {
    min-width: 0;
}

.identification-number-input__name {
    font-weight: 410;
    color: var(--vz-body-color);
}
</style>
