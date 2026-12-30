<script>
    import { isBlank } from '../../utils/thirdPartyDisplay.js';

    /**
     * Campos de solo lectura de la ficha del tercero, en la misma grilla que el
     * formulario: rótulo arriba y valor debajo (una línea por elemento si es una
     * lista); sin valor, «Sin definir» en gris.
     */
    export default {
        name: 'DetailFields',
        props: {
            /** `[{ label, value, col? }]`; `value` puede ser texto o lista de textos. */
            fields: { type: Array, required: true },
            /** Columnas de cada campo si no trae `col`. */
            col: { type: String, default: 'col-sm-6 col-lg-4' },
        },
        methods: {
            lines(value) {
                return (Array.isArray(value) ? value : [value]).filter((line) => !isBlank(line));
            },
        },
    };
</script>

<template>
    <div class="row g-3 detail-fields">
        <div v-for="field in fields" :key="field.label" :class="field.col || col">
            <p class="detail-fields__label">{{ field.label }}</p>
            <template v-if="lines(field.value).length">
                <p v-for="line in lines(field.value)" :key="line" class="detail-fields__value">{{ line }}</p>
            </template>
            <p v-else class="detail-fields__value detail-fields__value--empty">Sin definir</p>
        </div>
    </div>
</template>

<style scoped>
.detail-fields__label {
    margin-bottom: 0.25rem;
    font-size: 0.75rem;
    color: var(--vz-secondary-color);
}

.detail-fields__value {
    margin-bottom: 0;
    font-weight: 500;
    color: var(--vz-body-color);
    overflow-wrap: anywhere;
}

.detail-fields__value--empty {
    font-weight: 400;
    color: var(--vz-secondary-color);
}
</style>
