<script>
    /**
     * Submenú vertical con las secciones de una pestaña (nav-pills de Velzon con
     * la sección activa en tono suave, no sólido), con el mismo contador por
     * sección que las pestañas: rojo para errores,
     * amarillo para pendientes y gris para la cantidad de registros.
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
             * `[{ key, label, description?, icon?, errors?, warning?, count?, disabled?, group? }]`.
             * `group` agrupa secciones bajo un título (p. ej. «Información RUT»).
             */
            sections: { type: Array, required: true },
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
    <nav class="nav nav-pills flex-column gap-1" aria-label="Secciones">
        <template v-for="(section, index) in sections" :key="section.key">
        <span v-if="startsGroup(index)" class="text-uppercase fs-10 fw-semibold text-muted px-2" :class="index ? 'mt-3' : ''">{{ section.group }}</span>
        <a
            href="#"
            class="nav-link d-flex align-items-center gap-2 px-2 py-2"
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
            <span v-if="section.errors > 0" class="badge rounded-pill bg-danger" title="Campos pendientes en esta sección">{{ section.errors }}</span>
            <span v-else-if="section.warning" class="badge bg-warning-subtle text-warning">{{ section.warning }}</span>
            <span v-else-if="section.count > 0" class="badge bg-light text-muted">{{ section.count }}</span>
        </a>
        </template>
    </nav>
</template>
