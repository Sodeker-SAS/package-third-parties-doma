<script>
    /**
     * Pestañas del encabezado de una tarjeta (nav-tabs-custom de Velzon), con
     * contador por pestaña: rojo para errores, amarillo para pendientes y gris
     * para la cantidad de registros.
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
             * `[{ key, label, icon?, errors?, warning?, count?, disabled?, removable? }]`.
             * `errors` y `count` se pintan solo si son mayores que cero; `warning`,
             * si trae valor.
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
            visibleTabs() {
                return this.tabs.slice(0, this.visibleCount);
            },
            hiddenTabs() {
                return this.tabs.slice(this.visibleCount);
            },
            activeHiddenTab() {
                return this.hiddenTabs.find((tab) => tab.key === this.modelValue) ?? null;
            },
            /** Pendientes de las ocultas, para que no se pierdan detrás de «Más». */
            hiddenErrors() {
                return this.hiddenTabs.reduce((total, tab) => total + (Number(tab.errors) || 0), 0);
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
                        <span v-if="tab.errors > 0" class="badge rounded-pill bg-danger ms-1" title="Campos pendientes en esta pestaña">{{ tab.errors }}</span>
                        <span v-else-if="tab.warning" class="badge bg-warning-subtle text-warning ms-1">{{ tab.warning }}</span>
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
                        <span v-if="hiddenErrors > 0" class="badge rounded-pill bg-danger ms-1" title="Campos pendientes en pestañas ocultas">{{ hiddenErrors }}</span>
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
                            <span v-if="tab.errors > 0" class="badge rounded-pill bg-danger ms-2">{{ tab.errors }}</span>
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
                <li v-for="tab in tabs" :key="tab.key" class="nav-item" data-measure-tab>
                    <span class="nav-link">
                        <i v-if="tab.icon" :class="tab.icon" class="align-bottom me-1"></i>{{ tab.label }}
                        <span v-if="tab.errors > 0" class="badge rounded-pill bg-danger ms-1">{{ tab.errors }}</span>
                        <span v-else-if="tab.warning" class="badge ms-1">{{ tab.warning }}</span>
                        <span v-else-if="tab.count > 0" class="badge ms-1">{{ tab.count }}</span>
                        <span v-if="tab.removable" class="ms-2"><i class="ri-close-line"></i></span>
                    </span>
                </li>
                <li class="nav-item" data-measure-more>
                    <span class="nav-link dropdown-toggle">Más ({{ tabs.length }}) <span class="badge ms-1">00</span></span>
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
