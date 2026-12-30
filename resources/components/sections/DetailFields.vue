<script>
    import CopyButton from './CopyButton.vue';
    import { isBlank } from '../../utils/thirdPartyDisplay.js';

    /**
     * Campos de solo lectura de la ficha del tercero: rótulo pequeño arriba y valor
     * debajo, en una grilla que acomoda las columnas que quepan. Una lista va una
     * línea por elemento; sin valor, «Sin definir» en gris.
     *
     * Cada campo puede llevar `href` (tel:, mailto:) para abrirse y `copy` para un
     * botón de copiar: `true` copia el valor; un texto, ese texto.
     */
    export default {
        name: 'DetailFields',
        components: { CopyButton },
        props: {
            /** `[{ label, value, wide?, href?, copy?, copyLabel? }]`; `wide`, a todo el ancho. */
            fields: { type: Array, required: true },
            /** Columnas fijas desde pantallas medianas (p. ej. 4: todos en una fila); null, las que quepan. */
            columns: { type: Number, default: null },
        },
        methods: {
            lines(value) {
                return (Array.isArray(value) ? value : [value]).filter((line) => !isBlank(line));
            },
            copyValue(field) {
                return field.copy === true ? this.lines(field.value).join(' ') : String(field.copy);
            },
        },
    };
</script>

<template>
    <dl class="detail-fields" :class="{ 'detail-fields--fixed': columns }" :style="columns ? { '--detail-fields-columns': columns } : null">
        <div v-for="field in fields" :key="field.label" :class="{ 'detail-fields__item--wide': field.wide }">
            <dt class="detail-fields__label">{{ field.label }}</dt>
            <dd v-if="lines(field.value).length" class="detail-fields__value">
                <span class="detail-fields__text">
                    <template v-for="line in lines(field.value)" :key="line">
                        <a v-if="field.href" :href="field.href" class="d-block text-decoration-none">{{ line }}</a>
                        <span v-else class="d-block">{{ line }}</span>
                    </template>
                </span>
                <CopyButton v-if="field.copy" :value="copyValue(field)" :label="field.copyLabel || field.label.toLowerCase()" />
            </dd>
            <dd v-else class="detail-fields__value detail-fields__value--empty">Sin definir</dd>
        </div>
    </dl>
</template>

<style scoped>
.detail-fields {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(12.5rem, 1fr));
    gap: 1.25rem 1.5rem;
    margin: 0;
}

@media (min-width: 768px) {
    .detail-fields--fixed {
        grid-template-columns: repeat(var(--detail-fields-columns), minmax(0, 1fr));
    }
}

.detail-fields__item--wide {
    grid-column: 1 / -1;
}

.detail-fields__label {
    margin: 0;
    font-size: 0.8125rem;
    font-weight: 400;
    color: var(--vz-secondary-color);
}

.detail-fields__value {
    display: flex;
    align-items: center;
    gap: 0.25rem;
    margin: 0.125rem 0 0;
    font-weight: 500;
    color: var(--vz-heading-color, var(--vz-body-color));
}

.detail-fields__text {
    min-width: 0;
    overflow-wrap: anywhere;
}

.detail-fields__value--empty {
    font-weight: 400;
    color: var(--vz-secondary-color);
}
</style>
