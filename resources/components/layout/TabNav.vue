<script>
    import { fieldMark } from './fieldMark.js';

    /**
     * Pestañas del encabezado de una tarjeta (nav-tabs-custom de Velzon). Junto al
     * nombre, la marca «!» (`fieldMark`): roja con errores de validación y
     * amarilla con pendientes; luego la marca de la pestaña y la cantidad de
     * registros en gris.
     *
     * Las que caben en el ancho disponible se ven normales; las que no, se
     * agrupan en una última pestaña «Más (n)» que abre un menú con las ocultas.
     * Si la activa está oculta, «Más» se marca activa y muestra su nombre. El
     * cálculo se rehace al cambiar el tamaño (ResizeObserver).
     *
     * Va dentro de un `card-header`. Pieza interna del paquete: la usan el
     * formulario y la ficha del tercero.
     *
     * Una pestaña con `removable` muestra una X que emite `remove` con la pestaña.
     */
    export default {
        name: 'TabNav',
        emits: ['update:modelValue', 'remove'],
        props: {
            /** Clave de la pestaña activa (`v-model`). */
            modelValue: { type: String, default: null },
            /**
             * `[{ key, label, icon?, errors?, pending?, warning?, count?, disabled?, removable? }]`.
             * `errors`, `pending` y `count` se pintan solo si son mayores que cero;
             * `warning`, si trae valor.
             */
            tabs: { type: Array, required: true },
        },
        data() {
            return {
                /** Cuántas pestañas caben antes de «Más». */
                visibleCount: this.tabs.length,
                moreOpen: false,
                observer: null,
            };
        },
        computed: {
            /** Pestañas con su marca de errores o pendientes. */
            items() {
                return this.tabs.map((tab) => ({ ...tab, mark: fieldMark(tab) }));
            },
            visibleTabs() {
                return this.items.slice(0, this.visibleCount);
            },
            hiddenTabs() {
                return this.items.slice(this.visibleCount);
            },
            activeHiddenTab() {
                return this.hiddenTabs.find((tab) => tab.key === this.modelValue) ?? null;
            },
            /** Marca de las ocultas, para que no se pierda detrás de «Más». */
            hiddenMark() {
                const sum = (key) => this.hiddenTabs.reduce((total, tab) => total + (Number(tab[key]) || 0), 0);
                return fieldMark({ errors: sum('errors'), pending: sum('pending') });
            },
        },
        watch: {
            tabs: {
                deep: true,
                handler() {
                    this.$nextTick(this.measure);
                },
            },
        },
        mounted() {
            this.measure();
            if (typeof ResizeObserver !== 'undefined') {
                this.observer = new ResizeObserver(() => this.measure());
                this.observer.observe(this.$refs.container);
            }
            document.addEventListener('click', this.onDocumentClick);
        },
        beforeUnmount() {
            this.observer?.disconnect();
            document.removeEventListener('click', this.onDocumentClick);
        },
        methods: {
            select(tab) {
                this.moreOpen = false;
                if (tab.disabled || tab.key === this.modelValue) return;
                this.$emit('update:modelValue', tab.key);
            },
            remove(tab) {
                if (!tab.disabled) this.$emit('remove', tab);
            },
            /**
             * Mide las pestañas en la copia oculta y calcula cuántas caben junto a
             * «Más». Sin espacio suficiente, al menos la primera queda a la vista.
             */
            measure() {
                const container = this.$refs.container;
                const measurer = this.$refs.measurer;
                if (!container || !measurer) return;

                const available = container.clientWidth;
                const widths = Array.from(measurer.querySelectorAll('[data-measure-tab]')).map((item) => item.offsetWidth);
                const moreWidth = measurer.querySelector('[data-measure-more]')?.offsetWidth ?? 0;
                const total = widths.reduce((sum, width) => sum + width, 0);

                if (total <= available) {
                    this.visibleCount = this.tabs.length;
                    return;
                }

                let used = moreWidth;
                let count = 0;
                for (const width of widths) {
                    if (used + width > available) break;
                    used += width;
                    count += 1;
                }
                this.visibleCount = Math.max(1, count);
            },
            toggleMore() {
                this.moreOpen = !this.moreOpen;
            },
            onDocumentClick(event) {
                if (this.moreOpen && !this.$refs.more?.contains(event.target)) {
                    this.moreOpen = false;
                }
            },
        },
    };
</script>

<template>
    <div class="d-flex align-items-end gap-3">
        <div ref="container" class="flex-grow-1 position-relative tab-nav__container">
            <ul class="nav nav-tabs-custom card-header-tabs border-bottom-0 flex-nowrap tab-nav" role="tablist" style="border-bottom: 0 !important;">
                <li v-for="tab in visibleTabs" :key="tab.key" class="nav-item" role="presentation">
                    <a
                        href="#"
                        class="nav-link"
                        :class="{ active: tab.key === modelValue, disabled: tab.disabled }"
                        role="tab"
                        :aria-selected="tab.key === modelValue ? 'true' : 'false'"
                        :aria-disabled="tab.disabled ? 'true' : undefined"
                        :tabindex="tab.disabled ? -1 : undefined"
                        @click.prevent="select(tab)"
                    >
                        <i v-if="tab.icon" :class="tab.icon" class="align-bottom me-1"></i>{{ tab.label }}
                        <i
                            v-if="tab.mark"
                            class="ri-error-warning-fill fs-16 align-middle ms-1"
                            :class="`text-${tab.mark.tone}`"
                            role="img"
                            :title="tab.mark.title"
                            :aria-label="tab.mark.title"
                        ></i>
                        <span v-if="tab.warning" class="badge bg-warning-subtle text-warning ms-1">{{ tab.warning }}</span>
                        <span v-else-if="tab.count > 0" class="badge bg-light text-muted ms-1">{{ tab.count }}</span>
                        <span
                            v-if="tab.removable"
                            class="tab-nav__remove ms-2 text-muted"
                            role="button"
                            tabindex="0"
                            :title="`Quitar ${tab.label}`"
                            :aria-label="`Quitar ${tab.label}`"
                            @click.stop.prevent="remove(tab)"
                            @keydown.enter.stop.prevent="remove(tab)"
                            @keydown.space.stop.prevent="remove(tab)"
                        ><i class="ri-close-line align-middle"></i></span>
                    </a>
                </li>
                <!-- Las que no caben -->
                <li v-if="hiddenTabs.length" ref="more" class="nav-item dropdown" role="presentation">
                    <a
                        href="#"
                        class="nav-link dropdown-toggle"
                        :class="{ active: activeHiddenTab !== null }"
                        role="tab"
                        :aria-expanded="moreOpen ? 'true' : 'false'"
                        @click.prevent="toggleMore"
                    >
                        {{ activeHiddenTab ? activeHiddenTab.label : `Más (${hiddenTabs.length})` }}
                        <i
                            v-if="hiddenMark"
                            class="ri-error-warning-fill fs-16 align-middle ms-1"
                            :class="`text-${hiddenMark.tone}`"
                            role="img"
                            :title="`${hiddenMark.title} en pestañas ocultas`"
                            :aria-label="`${hiddenMark.title} en pestañas ocultas`"
                        ></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end" :class="{ show: moreOpen }">
                        <a
                            v-for="tab in hiddenTabs"
                            :key="tab.key"
                            href="#"
                            class="dropdown-item d-flex align-items-center"
                            :class="{ active: tab.key === modelValue, disabled: tab.disabled }"
                            @click.prevent="select(tab)"
                        >
                            <i v-if="tab.icon" :class="tab.icon" class="align-bottom me-1"></i>
                            <span class="flex-grow-1">{{ tab.label }}</span>
                            <i v-if="tab.mark" class="ri-error-warning-fill fs-16 ms-2" :class="`text-${tab.mark.tone}`" role="img" :title="tab.mark.title" :aria-label="tab.mark.title"></i>
                            <span v-else-if="tab.count > 0" class="badge bg-light text-muted ms-2">{{ tab.count }}</span>
                            <span
                                v-if="tab.removable"
                                class="tab-nav__remove ms-2"
                                role="button"
                                :title="`Quitar ${tab.label}`"
                                :aria-label="`Quitar ${tab.label}`"
                                @click.stop.prevent="remove(tab)"
                            ><i class="ri-close-line align-middle"></i></span>
                        </a>
                    </div>
                </li>
            </ul>

            <!-- Copia invisible para medir el ancho real de cada pestaña -->
            <ul ref="measurer" class="nav nav-tabs-custom flex-nowrap tab-nav__measurer" aria-hidden="true">
                <li v-for="tab in items" :key="tab.key" class="nav-item" data-measure-tab>
                    <span class="nav-link">
                        <i v-if="tab.icon" :class="tab.icon" class="align-bottom me-1"></i>{{ tab.label }}
                        <i v-if="tab.mark" class="ri-error-warning-fill fs-16 align-middle ms-1"></i>
                        <span v-if="tab.warning" class="badge ms-1">{{ tab.warning }}</span>
                        <span v-else-if="tab.count > 0" class="badge ms-1">{{ tab.count }}</span>
                        <span v-if="tab.removable" class="ms-2"><i class="ri-close-line"></i></span>
                    </span>
                </li>
                <li class="nav-item" data-measure-more>
                    <span class="nav-link dropdown-toggle">Más ({{ tabs.length }}) <i class="ri-error-warning-fill fs-16 align-middle ms-1"></i></span>
                </li>
            </ul>
        </div>
        <div v-if="$slots.end" class="flex-shrink-0 pb-2">
            <slot name="end" />
        </div>
    </div>
</template>

<style scoped>
/* Las pestañas no se parten en dos líneas: las que no caben van a «Más». */
.tab-nav__container {
    min-width: 0;
}

.tab-nav .nav-link {
    white-space: nowrap;
}

.tab-nav__measurer {
    position: absolute;
    top: 0;
    left: 0;
    visibility: hidden;
    pointer-events: none;
    height: 0;
    overflow: hidden;
}

.tab-nav__measurer .nav-link {
    white-space: nowrap;
}

.tab-nav .dropdown-menu {
    max-height: 20rem;
    overflow-y: auto;
}

.tab-nav__remove:hover,
.tab-nav__remove:focus-visible {
    color: var(--vz-danger) !important;
}
</style>
