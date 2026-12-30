<script>
    /**
     * Botón para copiar un dato de la ficha (cédula, dirección, teléfono, correo):
     * ícono de copiar y, por un momento, «Copiado» (o «No se pudo copiar»).
     */
    export default {
        name: 'CopyButton',
        props: {
            /** Texto que se copia. */
            value: { type: String, required: true },
            /** Qué se copia, para lectores de pantalla y el título: «número», «correo»… */
            label: { type: String, default: '' },
        },
        data() {
            return { status: null, timer: null };
        },
        computed: {
            title() {
                return this.label ? `Copiar ${this.label}` : 'Copiar';
            },
        },
        beforeUnmount() {
            clearTimeout(this.timer);
        },
        methods: {
            async copy() {
                try {
                    await navigator.clipboard.writeText(this.value);
                    this.status = 'done';
                } catch (error) {
                    this.status = 'failed';
                }
                clearTimeout(this.timer);
                this.timer = setTimeout(() => { this.status = null; }, 1800);
            },
        },
    };
</script>

<template>
    <button
        type="button"
        class="copy-button"
        :class="{ 'is-done': status === 'done', 'is-failed': status === 'failed' }"
        :title="title"
        :aria-label="title"
        @click.stop.prevent="copy"
    >
        <i :class="status === 'done' ? 'ri-check-line' : 'ri-file-copy-line'" aria-hidden="true"></i>
        <span v-if="status" class="copy-button__text" role="status">{{ status === 'done' ? 'Copiado' : 'No se pudo copiar' }}</span>
    </button>
</template>

<style scoped>
.copy-button {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    flex: none;
    height: 1.75rem;
    min-width: 1.75rem;
    margin: -0.25rem 0;
    padding: 0 0.375rem;
    border: 0;
    border-radius: var(--vz-border-radius, 0.25rem);
    background: transparent;
    color: var(--vz-secondary-color);
    font-size: 0.75rem;
    font-weight: 400;
    line-height: 1;
    vertical-align: middle;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.copy-button i {
    font-size: 0.9375rem;
}

.copy-button:hover,
.copy-button:focus-visible {
    background-color: var(--vz-light);
    color: var(--vz-primary);
    outline: none;
}

/* Copiado: solo el texto en color, sin fondo (aunque el mouse siga encima). */
.copy-button.is-done,
.copy-button.is-failed {
    background-color: transparent;
}

.copy-button.is-done {
    color: var(--vz-success);
}

.copy-button.is-failed {
    color: var(--vz-danger);
}
</style>
