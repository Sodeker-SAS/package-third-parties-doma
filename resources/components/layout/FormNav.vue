<script>
    import { fieldMark } from './fieldMark.js';

    /** Errores y pendientes juntos: el número de la marca. */
    const markCount = (item) => (Number(item?.errors) || 0) + (Number(item?.pending) || 0);

    /** «Falta 1» / «Faltan 3», para lectores de pantalla y el título de la marca. */
    const missingText = (count) => (count === 1 ? 'Falta 1' : `Faltan ${count}`);

    /**
     * Menú del formulario del tercero: un grupo por pestaña (Información Básica,
     * Perfil Tributario, Colaborador…) y, debajo, sus secciones unidas por una
     * guía, como un árbol. Cada grupo se pliega y despliega; el de la sección
     * abierta se despliega solo.
     *
     * Marcas, a la derecha:
     *  - una sección con campos por llenar lleva la cantidad: roja si la
     *    validación los rechazó (`errors`) y amarilla si aún no se han validado
     *    (`pending`);
     *  - una sección obligatoria (`required`) sin faltantes lleva el visto verde;
     *  - si no, la marca de la sección («Lectura») o sus registros en gris.
     * El grupo plegado suma las de sus secciones, para que no se pierdan.
     *
     * La lista se desplaza por dentro cuando no cabe a lo alto (la columna lateral
     * queda fija). Si quedan secciones abajo, fuera de la vista, un aviso al pie
     * dice cuántas son y cuántos campos faltan en ellas, y baja la lista al
     * tocarlo. La sección abierta se trae a la vista al cambiar.
     *
     * Pieza interna del paquete: la usa el formulario del tercero en su columna
     * lateral, entre el perfil y la firma.
     */
    export default {
        name: 'FormNav',
        emits: ['select'],
        props: {
            /**
             * `[{ key, label, icon?, errors?, pending?, sections }]`, con
             * `sections: [{ key, label, description?, icon?, errors?, pending?, required?, warning?, count?, disabled? }]`.
             */
            groups: { type: Array, required: true },
            /** Grupo (pestaña) abierto. */
            activeGroup: { type: String, default: null },
            /** Sección abierta del grupo activo. */
            activeSection: { type: String, default: null },
        },
        data() {
            return {
                /** Grupos plegados a mano: `{ clave: true }`. */
                collapsed: {},
                /** Secciones que quedan abajo, fuera de la vista: `{ count, missing }`. */
                below: { count: 0, missing: 0 },
                observer: null,
            };
        },
        computed: {
            items() {
                return this.groups.map((group) => {
                    const sections = group.sections.map((section, index) => ({
                        ...section,
                        active: group.key === this.activeGroup && section.key === this.activeSection,
                        last: index === group.sections.length - 1,
                        badge: this.badgeFor(section),
                    }));
                    const count = markCount(group);
                    const requiredSections = sections.filter((section) => section.required);
                    return {
                        ...group,
                        sections,
                        open: !this.collapsed[group.key],
                        badge: count ? { tone: fieldMark(group)?.tone ?? 'warning', text: String(count), title: missingText(count) } : null,
                        complete: !count && requiredSections.length > 0,
                    };
                });
            },
            belowText() {
                const { count } = this.below;
                return count === 1 ? '1 sección más' : `${count} secciones más`;
            },
            belowMissingText() {
                const { missing } = this.below;
                if (!missing) return '';
                return missing === 1 ? 'Falta 1' : `Faltan ${missing}`;
            },
        },
        watch: {
            /** Al abrir una sección de otro grupo (p. ej. tras validar), su grupo se despliega. */
            activeGroup: {
                immediate: true,
                handler(key) {
                    if (key && this.collapsed[key]) this.collapsed = { ...this.collapsed, [key]: false };
                },
            },
            activeSection() {
                this.$nextTick(this.revealActive);
            },
            groups: {
                deep: true,
                handler() {
                    this.$nextTick(this.measure);
                },
            },
            collapsed() {
                this.$nextTick(this.measure);
            },
        },
        mounted() {
            this.$nextTick(() => {
                this.revealActive();
                this.measure();
            });
            if (typeof ResizeObserver !== 'undefined') {
                this.observer = new ResizeObserver(() => this.measure());
                this.observer.observe(this.$refs.scroller);
            }
        },
        beforeUnmount() {
            this.observer?.disconnect();
        },
        methods: {
            /** Marca de la derecha de una sección: faltantes, «Lectura» o registros. */
            badgeFor(section) {
                const count = markCount(section);
                if (count) return { tone: fieldMark(section)?.tone ?? 'warning', text: String(count), title: missingText(count) };
                if (section.warning) return { tone: 'warning', text: section.warning, title: section.warning };
                if (section.count > 0) return { tone: 'muted', text: String(section.count), title: `${section.count} registros` };
                return null;
            },
            toggle(group) {
                this.collapsed = { ...this.collapsed, [group.key]: group.open };
            },
            select(group, section) {
                if (section.disabled) return;
                this.$emit('select', group.key, section.key);
            },
            /**
             * Cuenta las secciones que quedan abajo, fuera de la vista (más de la
             * mitad tapada), y los campos que faltan en ellas.
             */
            measure() {
                const scroller = this.$refs.scroller;
                if (!scroller) return;
                const bottom = scroller.getBoundingClientRect().bottom;
                let count = 0;
                let missing = 0;
                scroller.querySelectorAll('[data-nav-section]').forEach((element) => {
                    const box = element.getBoundingClientRect();
                    if (!box.height || box.top + box.height * 0.5 <= bottom) return;
                    count += 1;
                    missing += Number(element.dataset.missing) || 0;
                });
                if (count !== this.below.count || missing !== this.below.missing) this.below = { count, missing };
            },
            /** Baja la lista casi una vista completa. */
            scrollDown() {
                const scroller = this.$refs.scroller;
                if (!scroller) return;
                scroller.scrollBy({ top: Math.max(44, scroller.clientHeight - 44), behavior: this.motion() });
            },
            /** Trae la sección abierta a la vista si quedó arriba o abajo de la lista. */
            revealActive() {
                const scroller = this.$refs.scroller;
                const active = scroller?.querySelector('[aria-current="step"]');
                if (!active) return;
                const list = scroller.getBoundingClientRect();
                const item = active.getBoundingClientRect();
                // El aviso del pie tapa el final de la lista: se deja su espacio.
                const reserve = this.below.count ? 44 : 8;
                if (item.top < list.top) scroller.scrollBy({ top: item.top - list.top - 8, behavior: this.motion() });
                else if (item.bottom > list.bottom - reserve) scroller.scrollBy({ top: item.bottom - list.bottom + reserve, behavior: this.motion() });
            },
            motion() {
                return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
            },
        },
    };
</script>

<template>
    <div class="form-nav">
        <div ref="scroller" class="form-nav__scroll" @scroll.passive="measure">
        <nav v-for="group in items" :key="group.key" class="form-nav__group" :aria-label="group.label">
            <button
                type="button"
                class="form-nav__toggle"
                :aria-expanded="group.open ? 'true' : 'false'"
                @click="toggle(group)"
            >
                <i :class="group.icon || 'ri-folder-2-line'" class="fs-16 flex-shrink-0" aria-hidden="true"></i>
                <span class="flex-grow-1 text-truncate">{{ group.label }}</span>
                <template v-if="!group.open">
                    <i v-if="group.complete" class="ri-checkbox-circle-fill fs-15 text-success" role="img" aria-label="Completo" title="Completo"></i>
                    <span
                        v-else-if="group.badge"
                        class="form-nav__count"
                        :class="`form-nav__count--${group.badge.tone}`"
                        :title="group.badge.title"
                        :aria-label="group.badge.title"
                    >{{ group.badge.text }}</span>
                </template>
                <i class="ri-arrow-down-s-line fs-16 form-nav__chevron" :class="{ 'form-nav__chevron--open': group.open }" aria-hidden="true"></i>
            </button>

            <ul v-show="group.open" class="form-nav__list">
                <li
                    v-for="section in group.sections"
                    :key="section.key"
                    class="form-nav__item"
                    :class="{ 'form-nav__item--last': section.last }"
                    data-nav-section
                    :data-missing="(Number(section.errors) || 0) + (Number(section.pending) || 0)"
                >
                    <a
                        href="#"
                        class="form-nav__link"
                        :class="{ 'form-nav__link--active': section.active, 'form-nav__link--disabled': section.disabled }"
                        :title="section.description || undefined"
                        :aria-current="section.active ? 'step' : undefined"
                        :aria-disabled="section.disabled ? 'true' : undefined"
                        :tabindex="section.disabled ? -1 : undefined"
                        @click.prevent="select(group, section)"
                    >
                        <i v-if="section.icon" :class="section.icon" class="fs-15 flex-shrink-0" aria-hidden="true"></i>
                        <span class="flex-grow-1 lh-sm">{{ section.label }}</span>
                        <span
                            v-if="section.badge"
                            class="form-nav__count"
                            :class="`form-nav__count--${section.badge.tone}`"
                            :title="section.badge.title"
                            :aria-label="section.badge.title"
                        >{{ section.badge.text }}</span>
                        <i v-else-if="section.required" class="ri-checkbox-circle-fill fs-15 text-success" role="img" aria-label="Completa" title="Completa"></i>
                    </a>
                </li>
            </ul>
        </nav>
        </div>
        <!-- Aviso de secciones que quedan abajo, con lo que falta en ellas -->
        <button v-if="below.count" type="button" class="form-nav__more" @click="scrollDown">
            {{ belowText }}
            <span v-if="belowMissingText" class="form-nav__count form-nav__count--warning">{{ belowMissingText }}</span>
            <i class="ri-arrow-down-line" aria-hidden="true"></i>
        </button>
    </div>
</template>

<style scoped>
.form-nav {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
}

.form-nav__scroll {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 0.75rem 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    scrollbar-width: thin;
}

.form-nav__more {
    flex: none;
    min-height: 2.5rem;
    margin: 0 1rem;
    padding: 0.25rem 0.625rem;
    border: 0;
    border-top: 1px solid var(--vz-border-color);
    background: transparent;
    color: var(--vz-primary);
    font-size: 0.75rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.form-nav__more:hover {
    background-color: var(--vz-light);
}

.form-nav__more:focus-visible {
    outline: 2px solid var(--vz-primary);
    outline-offset: -2px;
}

.form-nav__toggle {
    width: 100%;
    min-height: 2.5rem;
    padding: 0.375rem 0.625rem;
    font-size: 0.8125rem;
    border: 0;
    border-radius: var(--vz-border-radius, 0.25rem);
    background: transparent;
    color: var(--vz-heading-color, var(--vz-body-color));
    font-weight: 600;
    text-align: left;
    display: flex;
    align-items: center;
    gap: 0.625rem;
}

.form-nav__toggle:hover,
.form-nav__link:not(.form-nav__link--active):not(.form-nav__link--disabled):hover {
    background-color: var(--vz-light);
}

.form-nav__chevron {
    flex-shrink: 0;
    color: var(--vz-secondary-color);
    transition: transform 0.15s ease;
}

.form-nav__chevron--open {
    transform: rotate(180deg);
}

/* Secciones: guía vertical a la izquierda que termina en codo en la última. */
.form-nav__list {
    list-style: none;
    margin: 0 0 0.25rem;
    padding: 0 0 0 1.25rem;
}

.form-nav__item {
    position: relative;
    padding-left: 0.875rem;
}

.form-nav__item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 0.625rem;
    border-left: 1px solid var(--vz-border-color);
}

.form-nav__item--last::before {
    bottom: 50%;
    border-bottom: 1px solid var(--vz-border-color);
    border-bottom-left-radius: 0.5rem;
}

.form-nav__link {
    min-height: 2.125rem;
    padding: 0.3125rem 0.625rem;
    font-size: 0.75rem;
    border-radius: var(--vz-border-radius, 0.25rem);
    color: var(--vz-body-color);
    display: flex;
    align-items: center;
    gap: 0.625rem;
    text-decoration: none;
}

.form-nav__link--active {
    background-color: var(--vz-primary-bg-subtle);
    color: var(--vz-primary);
    font-weight: 600;
}

.form-nav__link--disabled {
    opacity: 0.5;
    pointer-events: none;
}

.form-nav__count {
    flex-shrink: 0;
    min-width: 1.25rem;
    height: 1.25rem;
    padding: 0 0.375rem;
    border-radius: 1rem;
    font-size: 0.6875rem;
    font-weight: 600;
    line-height: 1.25rem;
    text-align: center;
}

/*
 * Tonos de las marcas: fondo suave. El pendiente lleva el texto gris de
 * `text-muted`: el ámbar del tema (y su tono «emphasis», apenas más oscuro en
 * galaxy) no se lee sobre fondo claro, y el texto normal resalta de más.
 */
.form-nav__count--warning {
    background-color: var(--vz-warning-bg-subtle);
    color: var(--vz-secondary-color);
}

.form-nav__count--danger {
    background-color: var(--vz-danger-bg-subtle);
    color: var(--vz-danger-text-emphasis);
}

.form-nav__count--muted {
    background-color: var(--vz-light);
    color: var(--vz-secondary-color);
}

.form-nav__toggle:focus-visible,
.form-nav__link:focus-visible {
    outline: 2px solid var(--vz-primary);
    outline-offset: 1px;
}
</style>
