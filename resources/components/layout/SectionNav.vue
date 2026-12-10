<script>
    import { fieldMark } from './fieldMark.js';

    /**
     * Submenú vertical con las secciones de una pestaña (nav-pills de Velzon con
     * la sección activa en tono suave, no sólido). En la esquina superior derecha
     * de cada sección, la marca «!» (`fieldMark`): roja con errores de validación
     * y amarilla con pendientes. En la línea, la marca de la sección («Lectura») y
     * la cantidad de registros en gris.
     *
     * Los títulos de grupo van alineados con el borde de las secciones; desde el
     * segundo grupo, con una línea a la derecha que lo separa del anterior.
     *
     * Pieza interna del paquete: la usa el formulario del tercero a la izquierda
     * de cada pestaña.
     */
    export default {
        name: 'SectionNav',
        emits: ['update:modelValue'],
        props: {
            /** Clave de la sección activa (`v-model`). */
            modelValue: { type: String, default: null },
            /**
             * `[{ key, label, description?, icon?, errors?, pending?, warning?, count?, disabled?, group? }]`.
             * `group` agrupa secciones bajo un título (p. ej. «Información RUT»).
             */
            sections: { type: Array, required: true },
        },
        computed: {
            /** Secciones con su marca de errores o pendientes. */
            items() {
                return this.sections.map((section) => ({ ...section, mark: fieldMark(section) }));
            },
        },
        methods: {
            /** La sección abre un grupo nuevo: lleva el título del grupo encima. */
            startsGroup(index) {
                const group = this.sections[index].group;
                return !!group && (index === 0 || this.sections[index - 1].group !== group);
            },
            select(section) {
                if (section.disabled || section.key === this.modelValue) return;
                this.$emit('update:modelValue', section.key);
            },
        },
    };
</script>

<template>
    <nav class="nav nav-pills flex-column gap-2" aria-label="Secciones">
        <template v-for="(section, index) in items" :key="section.key">
        <div v-if="startsGroup(index)" class="d-flex align-items-center gap-2" :class="index ? 'mt-3' : ''">
            <span class="text-uppercase fs-10 fw-semibold text-muted text-nowrap">{{ section.group }}</span>
            <span v-if="index" class="flex-grow-1 border-top"></span>
        </div>
        <a
            href="#"
            class="nav-link position-relative d-flex align-items-center gap-2 px-2 py-2"
            :class="{ 'active bg-primary-subtle text-primary shadow-none': section.key === modelValue, disabled: section.disabled }"
            :aria-current="section.key === modelValue ? 'true' : undefined"
            :aria-disabled="section.disabled ? 'true' : undefined"
            :tabindex="section.disabled ? -1 : undefined"
            @click.prevent="select(section)"
        >
            <i v-if="section.icon" :class="section.icon" class="fs-17 flex-shrink-0"></i>
            <span class="flex-grow-1 lh-sm overflow-hidden">
                <span class="d-block fs-13 fw-medium text-truncate">{{ section.label }}</span>
                <span v-if="section.description" class="d-block fs-11 text-muted mt-1">{{ section.description }}</span>
            </span>
            <span v-if="section.warning" class="badge bg-warning-subtle text-warning">{{ section.warning }}</span>
            <span v-else-if="section.count > 0" class="badge bg-light text-muted">{{ section.count }}</span>
            <i
                v-if="section.mark"
                class="ri-error-warning-fill section-nav__mark position-absolute top-0 start-100 translate-middle fs-16 rounded-circle"
                :class="`text-${section.mark.tone}`"
                role="img"
                :title="section.mark.title"
                :aria-label="section.mark.title"
            ></i>
        </a>
        </template>
    </nav>
</template>

<style scoped>
/* Marca «!» en la esquina: el fondo de la tarjeta detrás del ícono tapa el borde del ítem. */
.section-nav__mark {
    z-index: 1;
    line-height: 1;
    background-color: var(--vz-card-bg, var(--vz-secondary-bg));
}
</style>
