<script>
    /** Desde cuántos tipos la lista trae buscador. */
    const SEARCH_FROM = 7;
    /** Margen mínimo entre la lista y los bordes de la pantalla (px). */
    const VIEWPORT_GUTTER = 16;
    /** Separación entre el botón «+ Tipo» y la lista (px). */
    const MENU_GAP = 4;

    /**
     * Tipos tercero en el encabezado del formulario: una etiqueta por tipo marcado,
     * con su X para quitarlo, y «+ Tipo», que abre la lista de los tipos de la
     * empresa con casillas y las pestañas que abre cada uno (`tabsOf`).
     *
     * Las etiquetas van en una sola fila: las que no caben se agrupan en «··· +N»,
     * que abre un recuadro con ellas (como los filtros de nómina y de documentos).
     *
     * La lista se abre debajo del botón, de izquierda a derecha; si no cabe a la
     * derecha, se alinea con el borde derecho del botón y crece hacia la izquierda.
     * Sigue al botón mientras está abierta: al marcar o quitar un tipo, o al cambiar
     * el ancho del encabezado, se vuelve a ubicar.
     *
     * No cambia el formulario: emite `toggle(type, event)` y el formulario decide
     * (al quitar puede pedir confirmación y, si se cancela desde la lista, devolver
     * la casilla con `event.target.checked`).
     */
    export default {
        name: 'ThirdPartyTypesPicker',
        emits: ['toggle'],
        props: {
            /** Tipos tercero de la empresa: `[{ id, description }]`. */
            types: { type: Array, required: true },
            /** Ids marcados, como texto. */
            selectedIds: { type: Array, default: () => [] },
            /** Pestañas que abre un tipo: `(type) => [{ code, name }]`. */
            tabsOf: { type: Function, required: true },
            /** Ids (texto) que el tercero ya tenía y no se quitan: sin X y su casilla fija. */
            lockedIds: { type: Array, default: () => [] },
            disabled: { type: Boolean, default: false },
            invalid: { type: Boolean, default: false },
        },
        data() {
            return {
                open: false,
                search: '',
                menuPosition: null,
                /** Etiquetas que caben en la fila (las demás van a «··· +N»). */
                fitting: Infinity,
                moreOpen: false,
            };
        },
        computed: {
            selectedTypes() {
                return this.types.filter((type) => this.selectedIds.includes(String(type.id)));
            },
            visibleTypes() {
                return this.selectedTypes.slice(0, this.fitting);
            },
            hiddenTypes() {
                return this.selectedTypes.slice(this.fitting);
            },
            showSearch() {
                return this.types.length >= SEARCH_FROM;
            },
            /** Oculta la lista hasta ubicarla, para que no se vea saltar. */
            menuStyle() {
                if (!this.menuPosition) return { top: 0, left: 0, visibility: 'hidden' };
                return { top: `${this.menuPosition.top}px`, left: `${this.menuPosition.left}px` };
            },
            rows() {
                const term = this.search.trim().toLocaleLowerCase('es');
                return this.types
                    .filter((type) => !term || String(type.description).toLocaleLowerCase('es').includes(term))
                    .map((type) => ({
                        type,
                        checked: this.selectedIds.includes(String(type.id)),
                        tabs: this.tabsOf(type).map((tab) => tab.name),
                    }));
            },
        },
        watch: {
            disabled(value) {
                if (value) this.open = false;
            },
            open(value) {
                if (!value) this.menuPosition = null;
            },
            /** Las etiquetas que entran o salen corren el botón: la lista lo sigue. */
            async selectedIds() {
                await this.$nextTick();
                this.measure();
                if (this.open) this.placeMenu();
            },
        },
        mounted() {
            document.addEventListener('click', this.onDocumentClick);
            window.addEventListener('resize', this.onResize);
            // El ancho del encabezado también cambia sin cambiar la ventana (p. ej. al plegar el menú lateral).
            this.resizeObserver = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(this.onResize);
            this.resizeObserver?.observe(this.$refs.root);
            this.$nextTick(this.measure);
        },
        beforeUnmount() {
            document.removeEventListener('click', this.onDocumentClick);
            window.removeEventListener('resize', this.onResize);
            this.resizeObserver?.disconnect();
        },
        methods: {
            async toggleMenu() {
                if (this.disabled) return;
                this.open = !this.open;
                this.moreOpen = false;
                this.search = '';
                if (!this.open) return;
                await this.$nextTick();
                this.placeMenu();
                if (this.showSearch) this.$refs.search?.focus({ preventScroll: true });
            },
            /**
             * Ubica la lista debajo de «+ Tipo»: desde su borde izquierdo si cabe hasta
             * el borde derecho de la pantalla; si no, desde su borde derecho hacia la
             * izquierda. En pantallas angostas se ajusta para no salirse por ningún lado.
             */
            placeMenu() {
                const { root, add, menu } = this.$refs;
                if (!root || !add || !menu) return;
                const box = root.getBoundingClientRect();
                const button = add.getBoundingClientRect();
                const width = menu.offsetWidth;
                const limit = document.documentElement.clientWidth - VIEWPORT_GUTTER;
                const start = button.left + width <= limit ? button.left : button.right - width;
                const left = Math.max(VIEWPORT_GUTTER, Math.min(start, limit - width));
                this.menuPosition = { top: button.bottom - box.top + MENU_GAP, left: left - box.left };
            },
            onResize() {
                this.measure();
                if (this.open) this.placeMenu();
            },
            /**
             * Cuántas etiquetas caben en la fila junto a «+ Tipo» (y a «··· +N» si
             * algo no cabe), con las medidas de una copia oculta de todas.
             */
            measure() {
                const { root, measure } = this.$refs;
                if (!root || !measure) return;
                const gap = parseFloat(getComputedStyle(root).columnGap) || 0;
                const available = root.clientWidth;
                const chips = Array.from(measure.querySelectorAll('[data-chip]')).map((el) => el.offsetWidth);
                const addWidth = this.$refs.add ? this.$refs.add.offsetWidth + gap : 0;
                const moreWidth = (measure.querySelector('[data-more]')?.offsetWidth ?? 0) + gap;
                const total = chips.reduce((sum, width, index) => sum + width + (index ? gap : 0), 0) + addWidth;
                let fitting = chips.length;
                if (total > available) {
                    let used = addWidth + moreWidth;
                    fitting = 0;
                    for (const width of chips) {
                        if (used + width + (fitting ? gap : 0) > available) break;
                        used += width + (fitting ? gap : 0);
                        fitting += 1;
                    }
                }
                // Al menos una etiqueta a la vista antes de «··· +N» (si es larga, se corta con «…»).
                if (chips.length) fitting = Math.max(1, fitting);
                if (fitting !== this.fitting) this.fitting = fitting;
                if (!this.hiddenTypes.length) this.moreOpen = false;
            },
            toggleMore() {
                this.moreOpen = !this.moreOpen;
                if (this.moreOpen) this.open = false;
            },
            /** Cierra la lista y el recuadro al hacer clic afuera; la confirmación de quitar un tipo no cuenta. */
            onDocumentClick(event) {
                if (event.target.closest?.('.swal2-container')) return;
                if (this.moreOpen && !this.$refs.moreBox?.contains(event.target)) this.moreOpen = false;
                if (!this.open) return;
                if (this.$refs.root?.contains(event.target)) return;
                this.open = false;
            },
        },
    };
</script>

<template>
    <div ref="root" class="third-party-types-picker d-flex flex-nowrap align-items-center justify-content-center gap-1 position-relative w-100" @keydown.esc="open = false; moreOpen = false">
        <span v-for="type in visibleTypes" :key="type.id" class="badge bg-primary-subtle text-primary d-inline-flex align-items-center gap-1 third-party-types-picker__chip" :title="type.description">
            <span class="third-party-types-picker__label">{{ type.description }}</span>
            <button
                v-if="!disabled && !lockedIds.includes(String(type.id))"
                type="button"
                class="third-party-types-picker__remove btn btn-link p-0 text-primary lh-1"
                :title="`Quitar ${type.description}`"
                :aria-label="`Quitar ${type.description}`"
                @click="$emit('toggle', type, $event)"
            >
                <i class="ri-close-line"></i>
            </button>
        </span>
        <span v-if="!selectedTypes.length" class="badge bg-light text-muted">Tercero Base</span>

        <!-- Las que no caben en la fila -->
        <div v-if="hiddenTypes.length" ref="moreBox" class="third-party-types-picker__more">
            <button
                type="button"
                class="third-party-types-picker__more-btn"
                :aria-expanded="moreOpen ? 'true' : 'false'"
                :aria-label="`${hiddenTypes.length} tipos más`"
                @click.stop="toggleMore"
            >
                <i class="ri-more-line"></i><span>+{{ hiddenTypes.length }}</span>
            </button>
            <div v-if="moreOpen" class="third-party-types-picker__more-menu" @click.stop>
                <span v-for="type in hiddenTypes" :key="type.id" class="badge bg-primary-subtle text-primary d-inline-flex align-items-center gap-1 third-party-types-picker__chip">
                    {{ type.description }}
                    <button
                        v-if="!disabled && !lockedIds.includes(String(type.id))"
                        type="button"
                        class="third-party-types-picker__remove btn btn-link p-0 text-primary lh-1"
                        :title="`Quitar ${type.description}`"
                        :aria-label="`Quitar ${type.description}`"
                        @click="$emit('toggle', type, $event)"
                    >
                        <i class="ri-close-line"></i>
                    </button>
                </span>
            </div>
        </div>

        <!-- Copia oculta para medir cuántas caben -->
        <div ref="measure" class="third-party-types-picker__measure" aria-hidden="true">
            <span v-for="type in selectedTypes" :key="type.id" data-chip class="badge bg-primary-subtle text-primary d-inline-flex align-items-center gap-1 third-party-types-picker__chip">
                <span class="third-party-types-picker__label">{{ type.description }}</span>
                <span v-if="!disabled && !lockedIds.includes(String(type.id))" class="third-party-types-picker__remove btn btn-link p-0 lh-1"><i class="ri-close-line"></i></span>
            </span>
            <span data-more class="third-party-types-picker__more-btn"><i class="ri-more-line"></i><span>+{{ selectedTypes.length }}</span></span>
        </div>

        <button
            v-if="!disabled"
            type="button"
            ref="add"
            class="third-party-types-picker__add btn btn-sm border border-dashed text-primary"
            :class="{ 'border-danger text-danger': invalid }"
            :aria-expanded="open ? 'true' : 'false'"
            @click="toggleMenu"
        >
            <i class="ri-add-line align-bottom me-1"></i>Tipo
        </button>

        <div v-if="open" ref="menu" class="dropdown-menu show p-0 third-party-types-picker__menu" :style="menuStyle">
            <div class="px-3 pt-3 pb-2">
                <h6 class="mb-1">Tipos Tercero</h6>
                <p class="text-muted fs-12 mb-0">Marque los que aplican al tercero.</p>
                <input
                    v-if="showSearch"
                    ref="search"
                    v-model="search"
                    type="search"
                    class="form-control form-control-sm mt-2"
                    placeholder="Buscar tipo..."
                >
            </div>
            <div class="third-party-types-picker__list border-top">
                <label
                    v-for="row in rows"
                    :key="row.type.id"
                    class="dropdown-item d-flex align-items-start gap-2 py-2 mb-0"
                    :class="{ 'bg-primary-subtle': row.checked }"
                >
                    <input
                        class="form-check-input flex-shrink-0 mt-1"
                        type="checkbox"
                        :checked="row.checked"
                        :disabled="row.checked && lockedIds.includes(String(row.type.id))"
                        @change="$emit('toggle', row.type, $event)"
                    >
                    <span class="third-party-types-picker__option">
                        <span class="d-block fw-medium text-truncate">{{ row.type.description }}</span>
                        <span class="d-block fs-12 text-muted text-truncate">
                            {{ row.tabs.length ? `Abre ${row.tabs.join(' · ')}` : 'Solo Información Básica' }}
                        </span>
                    </span>
                </label>
                <p v-if="!rows.length" class="text-muted fs-12 text-center px-3 py-3 mb-0">
                    {{ types.length ? 'Sin coincidencias.' : 'Sin tipos tercero en la empresa.' }}
                </p>
            </div>
            <p class="text-muted fs-12 border-top px-3 py-2 mb-0">
                <i class="ri-information-line align-bottom me-1"></i>Al quitar un tipo se cierran sus pestañas y se descarta lo diligenciado en ellas.
            </p>
        </div>
    </div>
</template>

<style scoped>
.third-party-types-picker__remove {
    font-size: 0.875rem;
    opacity: 0.75;
}

.third-party-types-picker__remove:hover {
    opacity: 1;
}

.third-party-types-picker__add {
    padding: 0.125rem 0.5rem;
    font-size: 0.75rem;
    line-height: 1.25;
}

.third-party-types-picker__add:hover {
    background-color: var(--vz-primary-bg-subtle);
}

/* La fila nunca crece más que el perfil: lo que no cabe va a «··· +N». */
.third-party-types-picker {
    min-width: 0;
    max-width: 100%;
}

.third-party-types-picker__chip {
    flex: none;
    min-width: 0;
    max-width: 100%;
    white-space: nowrap;
}

/* En la fila, una etiqueta larga se corta con «…» (el nombre completo va en el título). */
.third-party-types-picker__label {
    min-width: 0;
    max-width: 9rem;
    overflow: hidden;
    text-overflow: ellipsis;
}

.third-party-types-picker__more-menu .third-party-types-picker__label {
    max-width: none;
}

/* Copia para medir: caja de ancho cero (no desborda); cada pieza conserva su ancho. */
.third-party-types-picker__measure {
    position: absolute;
    top: 0;
    left: 0;
    display: flex;
    width: 0;
    height: 0;
    overflow: hidden;
    visibility: hidden;
    pointer-events: none;
}

.third-party-types-picker__measure > * {
    flex: none;
    /* Su caja mide 0: un max-width en % las dejaría en 0 y parecería que todo cabe. */
    max-width: none;
}

/* «··· +N» y su recuadro, como los filtros de nómina (FilterBar de Iris). */
.third-party-types-picker__more {
    position: relative;
    flex: none;
}

.third-party-types-picker__more-btn {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    padding: 0.125rem 0.4rem;
    border: 1px solid var(--vz-border-color);
    border-radius: var(--vz-border-radius, 0.25rem);
    background: var(--vz-light);
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1.25;
    color: var(--vz-secondary-color);
    white-space: nowrap;
    cursor: pointer;
    transition: border-color 0.12s, color 0.12s;
}

.third-party-types-picker__more-btn:hover,
.third-party-types-picker__more-btn[aria-expanded='true'] {
    border-color: var(--vz-primary);
    color: var(--vz-primary);
}

.third-party-types-picker__more-menu {
    position: absolute;
    top: calc(100% + 6px);
    left: 50%;
    z-index: 1000;
    transform: translateX(-50%);
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    width: max-content;
    min-width: 10rem;
    max-width: 16rem;
    max-height: 14rem;
    padding: 8px;
    overflow-y: auto;
    border: 1px solid var(--vz-border-color);
    border-radius: var(--vz-border-radius, 0.25rem);
    background: var(--vz-secondary-bg, var(--vz-card-bg));
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
}

.third-party-types-picker__menu {
    width: 20rem;
    max-width: calc(100vw - 2rem);
}

.third-party-types-picker__list {
    max-height: 18rem;
    overflow-y: auto;
}

.third-party-types-picker__option {
    min-width: 0;
}
</style>
