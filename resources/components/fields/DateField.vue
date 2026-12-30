<script>
    import flatPickr from 'vue-flatpickr-component';
    import 'flatpickr/dist/flatpickr.css';
    import { Spanish } from 'flatpickr/dist/l10n/es.js';

    /**
     * Campo de fecha con el mismo selector que el resto de DOMA (flatpickr en
     * español). Guarda `AAAA-MM-DD` y muestra `d M, AAAA`. Acepta fecha mínima y
     * máxima (`AAAA-MM-DD`) y marca el borde de error como los demás campos.
     */
    export default {
        name: 'DateField',
        components: { flatPickr },
        emits: ['update:modelValue', 'change'],
        props: {
            modelValue: { type: String, default: '' },
            id: { type: String, default: undefined },
            disabled: { type: Boolean, default: false },
            small: { type: Boolean, default: false },
            min: { type: String, default: null },
            max: { type: String, default: null },
            invalid: { type: Boolean, default: false },
            placeholder: { type: String, default: 'Seleccione...' },
        },
        computed: {
            value: {
                get() { return this.modelValue ?? ''; },
                set(value) {
                    const next = value ?? '';
                    if (next === (this.modelValue ?? '')) return;
                    this.$emit('update:modelValue', next);
                    this.$emit('change', next);
                },
            },
            inputClass() {
                return ['form-control', 'flatpickr-input', 'date-field__input', this.small ? 'form-control-sm' : '', this.invalid ? 'form-control--validation-error' : '']
                    .filter(Boolean)
                    .join(' ');
            },
            config() {
                return {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd M, Y',
                    altInputClass: this.inputClass,
                    locale: Spanish,
                    allowInput: false,
                    minDate: this.min || null,
                    maxDate: this.max || null,
                };
            },
        },
        watch: {
            invalid() {
                this.syncAltInput();
            },
            small() {
                this.syncAltInput();
            },
            disabled() {
                this.$nextTick(this.syncAltInput);
            },
        },
        mounted() {
            this.syncAltInput();
        },
        methods: {
            /**
             * flatpickr crea el input visible (`altInput`) una sola vez, con las clases
             * de ese momento; si `invalid` o `disabled` cambian después (o el campo nace
             * deshabilitado), solo lo recibe el input original, que está oculto. Aquí se
             * copian al visible.
             */
            syncAltInput() {
                const altInput = this.$refs.picker?.fp?.altInput;
                if (!altInput) return;
                altInput.classList.toggle('form-control--validation-error', this.invalid);
                altInput.classList.toggle('form-control-sm', this.small);
                altInput.disabled = this.disabled;
            },
        },
    };
</script>

<template>
    <div class="date-field position-relative">
        <flat-pickr
            ref="picker"
            :id="id"
            v-model="value"
            :config="config"
            :disabled="disabled"
            :placeholder="placeholder"
            :class="inputClass"
        />
        <i class="ri-calendar-2-line date-field__icon text-muted" aria-hidden="true"></i>
    </div>
</template>

<style scoped>
.date-field :deep(.date-field__input) {
    padding-right: 2.25rem;
}

.date-field :deep(.date-field__input[readonly]:not(:disabled)) {
    background-color: var(--vz-input-bg-custom, var(--vz-secondary-bg));
    cursor: pointer;
}

/* El tema pinta `.flatpickr-input[readonly]` con fondo de input y puntero, y
   gana al gris de deshabilitado de Bootstrap: aquí se devuelve. */
.date-field :deep(.date-field__input:disabled) {
    background-color: var(--vz-input-disabled-bg, var(--vz-tertiary-bg));
    cursor: default;
}

.date-field__icon {
    position: absolute;
    top: 50%;
    right: 0.75rem;
    transform: translateY(-50%);
    pointer-events: none;
}
</style>
