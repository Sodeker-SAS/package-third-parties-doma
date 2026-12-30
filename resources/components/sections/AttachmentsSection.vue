<script>
    import { Tooltip } from 'bootstrap';
    import { Fancybox } from '@fancyapps/ui/dist/fancybox/';
    import '@fancyapps/ui/dist/fancybox/fancybox.css';
    import Select2 from '../fields/Select2.vue';
    import DateField from '../fields/DateField.vue';
    import {
        createPendingAttachment,
        documentClassification,
        documentExpiryState,
        documentFilters,
        documentTypeOptions,
        filterDocuments,
        isImageAttachment,
    } from '../../utils/thirdPartyAttachments.js';
    import '../grid.css';
    import { useAlert } from '../../composables/useSweetAlert.js';

    const { showAlert } = useAlert();

    /** Alto mínimo de la lista con scroll, aunque la pantalla sea muy baja (~3 filas). */
    const MIN_SCROLL_HEIGHT = 150;

    /** Extensión en minúscula, con punto («.pdf»); '' si no tiene. */
    const extensionOf = (name) => {
        const match = /\.[^.]+$/.exec(String(name ?? ''));
        return match ? match[0].toLowerCase() : '';
    };

    /** Fecha `AAAA-MM-DD` como «05 mar 2026». */
    const formatDate = (value) => {
        if (!value) return '';
        const date = new Date(`${String(value).slice(0, 10)}T00:00:00`);
        return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' });
    };

    /** Tooltip de Bootstrap (`v-tooltip="texto"`); si el texto cambia, se actualiza. */
    const tooltip = {
        mounted(el, { value }) {
            Tooltip.getOrCreateInstance(el, { title: value, trigger: 'hover focus' });
        },
        updated(el, { value, oldValue }) {
            if (value !== oldValue) Tooltip.getInstance(el)?.setContent({ '.tooltip-inner': value });
        },
        beforeUnmount(el) {
            Tooltip.getInstance(el)?.dispose();
        },
    };

    /** Desde cuántos documentos se muestran los filtros. */
    const FILTERS_FROM = 5;

    const keyOf = (document) => document.uid ?? document.uuid;

    const typeKeyOf = (document) => (document.typeCode ? `${document.formCode}|${document.categoryCode}|${document.typeCode}` : '');

    /**
     * Documentos del tercero, en la misma grilla que los correos (grid.css): pie con
     * «Subir archivos» (también se sueltan sobre la grilla; sin documentos, la grilla
     * es la zona de carga), el contador en el encabezado «Archivo» y una fila
     * por archivo con el nombre, la clasificación (un selector agrupado por categoría,
     * del catálogo de los formularios que aplican), el detalle y las acciones
     * (ver y quitar). Si la clasificación vence, debajo va una sub-fila con
     * sus fechas. Desde cinco documentos, la lista se filtra (Todos, Sin clasificar,
     * cada categoría, Vencidos y Por vencer).
     *
     * Los nuevos se suben al guardar el tercero; los guardados se ven y se quitan, y
     * su clasificación ya no cambia. Con `readonly` solo se ven (la ficha).
     */
    export default {
        name: 'AttachmentsSection',
        components: { Select2, DateField },
        directives: { tooltip },
        emits: ['update:modelValue'],
        props: {
            /** Estado de adjuntos: `{ avatar, signature, documents, removed }`. */
            modelValue: { type: Object, required: true },
            /** Formularios con catálogo de documentos que aplican al tercero. */
            forms: { type: Array, default: () => [] },
            disabled: { type: Boolean, default: false },
            /** Los documentos guardados no se quitan (sin el permiso de editar); los nuevos sí. */
            protectSaved: { type: Boolean, default: false },
            /** Solo ver: sin cargar, clasificar ni quitar. */
            readonly: { type: Boolean, default: false },
            /** Acción para descargar cada documento guardado (la ficha). */
            downloadable: { type: Boolean, default: false },
            /** Segunda línea de la zona de carga: formatos y peso que acepta la app. */
            hint: { type: String, default: 'PDF, JPG, PNG, Word, Excel o PowerPoint · máximo 10 MB por archivo' },
            /**
             * Extensiones que acepta la app, separadas por coma (`.pdf,.docx`). Filtran el
             * selector y lo que se suelta; vacío, sin filtro. Deben coincidir con `hint`
             * y con lo que valida el backend al guardar.
             */
            accept: { type: String, default: '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx' },
            /** Peso máximo por archivo, en MB (el paquete valida 10 MB al subir). */
            maxSizeMb: { type: Number, default: 10 },
            /** A ras de la tarjeta de la sección por los cuatro lados (la sección es solo la grilla). */
            flush: { type: Boolean, default: false },
        },
        data() {
            return {
                dragging: false,
                filter: 'all',
                /** Filtros que caben en una fila (los demás van a «··· +N»). */
                fittingFilters: Infinity,
                moreOpen: false,
                /** Alto máximo de la lista (px) cuando llega al borde de la tarjeta; null, sin scroll. */
                scrollHeight: null,
            };
        },
        computed: {
            state() {
                return this.modelValue;
            },
            types() {
                return documentTypeOptions(this.forms);
            },
            documents() {
                return this.state.documents.map((document) => {
                    const typeKey = typeKeyOf(document);
                    return {
                        ...document,
                        key: keyOf(document),
                        typeKey,
                        type: this.types.find((type) => type.id === typeKey) ?? null,
                        classification: documentClassification(document, this.forms),
                        expiry: documentExpiryState(document),
                    };
                });
            },
            hasCatalog() {
                return this.types.length > 0;
            },
            filters() {
                return documentFilters(this.documents, this.forms);
            },
            /** Los filtros ayudan a navegar una lista larga; con pocos documentos sobran. */
            showFilters() {
                return this.documents.length >= FILTERS_FROM && this.filters.length > 2;
            },
            /**
             * Filtros en la fila y en «··· +N». El activo siempre se ve: si no
             * cabe, ocupa el último lugar de la fila.
             */
            filterSplit() {
                const all = this.filters;
                const count = Math.min(all.length, this.fittingFilters);
                if (count >= all.length) return { shown: all, hidden: [] };
                let shown = all.slice(0, Math.max(1, count));
                const active = all.find((item) => item.key === this.filter);
                if (active && !shown.includes(active)) shown = [...shown.slice(0, -1), active];
                return { shown, hidden: all.filter((item) => !shown.includes(item)) };
            },
            visibleDocuments() {
                return filterDocuments(this.documents, this.showFilters ? this.filter : 'all');
            },
            editable() {
                return !this.readonly && !this.disabled;
            },
            acceptedExtensions() {
                return String(this.accept ?? '').split(',').map((item) => item.trim().toLowerCase()).filter(Boolean)
                    .map((item) => (item.startsWith('.') ? item : `.${item}`));
            },
            countLabel() {
                const total = this.documents.length;
                if (!total) return 'Sin documentos';
                const pending = this.documents.filter((document) => document.pending).length;
                const label = total === 1 ? '1 documento' : `${total} documentos`;
                return pending && !this.readonly ? `${label} · ${pending} por subir` : label;
            },
            /** Columnas de la tabla (para el colspan de la sub-fila y del vacío). */
            columns() {
                return 3 + (this.hasCatalog ? 1 : 0) + (this.readonly && !this.documents.some((document) => document.url) ? 0 : 1);
            },
        },
        watch: {
            filters(filters) {
                if (!filters.some((filter) => filter.key === this.filter)) this.filter = 'all';
                this.$nextTick(this.measureFilters);
            },
            showFilters(value) {
                if (value) this.$nextTick(this.observeFilters);
                else this.unobserveFilters();
            },
        },
        mounted() {
            document.addEventListener('mousedown', this.closeMore);
            if (this.showFilters) this.$nextTick(this.observeFilters);
            this.$nextTick(this.observeScroll);
            window.addEventListener('resize', this.measureScroll);
        },
        beforeUnmount() {
            document.removeEventListener('mousedown', this.closeMore);
            this.unobserveFilters();
            window.removeEventListener('resize', this.measureScroll);
            this.scrollObserver?.disconnect();
        },
        // La lista aparece con el primer documento y cambia de alto con las filas
        // (vigencias, avisos): se observa la tabla nueva y se mide tras cada render.
        updated() {
            this.observeScroll();
            this.measureScroll();
        },
        methods: {
            /** Observa la tarjeta y la tabla (si la hay) para recalcular el scroll. */
            observeScroll() {
                if (typeof ResizeObserver === 'undefined') return;
                if (!this.scrollObserver) {
                    this.scrollObserver = new ResizeObserver(() => this.measureScroll());
                    const card = this.$el?.closest?.('.card');
                    if (card) this.scrollObserver.observe(card);
                }
                const table = this.$refs.scroller?.querySelector('table') ?? null;
                if (table === this.observedTable) return;
                if (this.observedTable) this.scrollObserver.unobserve(this.observedTable);
                if (table) this.scrollObserver.observe(table);
                this.observedTable = table;
            },
            /**
             * En una tarjeta de alto fijo (`tabs`), la lista crece hasta su borde
             * inferior y desde ahí se desplaza, con la cabecera y «Subir archivos»
             * siempre a la vista. Sin alto fijo (Suite), crece con su contenido.
             */
            measureScroll() {
                const scroller = this.$refs.scroller;
                // Sin documentos, u oculta (otra sección abierta): se mide al mostrarse.
                if (!scroller || !scroller.offsetParent) {
                    if (!scroller && this.scrollHeight !== null) this.scrollHeight = null;
                    return;
                }
                const card = this.$el.closest?.('.card');
                const minHeight = card ? parseFloat(getComputedStyle(card).minHeight) : 0;
                let height = null;
                if (minHeight) {
                    const cardFooter = Array.from(card.children).find((child) => child.classList.contains('card-footer'));
                    const gridFoot = this.$el.querySelector('.tp-grid__foot');
                    const bottom = card.getBoundingClientRect().top + minHeight - (cardFooter?.offsetHeight ?? 0);
                    const available = Math.max(MIN_SCROLL_HEIGHT, Math.floor(bottom - scroller.getBoundingClientRect().top - (gridFoot?.offsetHeight ?? 0)));
                    const table = scroller.querySelector('table');
                    if (table && table.offsetHeight > available) height = available;
                }
                if (height !== this.scrollHeight) this.scrollHeight = height;
            },
            update(patch) {
                this.$emit('update:modelValue', { ...this.state, ...patch });
            },
            patchDocument(key, values) {
                this.update({ documents: this.state.documents.map((document) => (keyOf(document) === key ? { ...document, ...values } : document)) });
            },
            pick() {
                if (this.editable) this.$refs.input?.click();
            },
            /**
             * Agrega los archivos que cumplen el formato y el peso. El selector ya filtra
             * por `accept`, pero lo que se suelta no: se revisa aquí y lo rechazado se
             * avisa por nombre.
             */
            addFiles(fileList) {
                const files = Array.from(fileList ?? []);
                if (!files.length || !this.editable) return;
                const allowed = this.acceptedExtensions;
                const maxBytes = this.maxSizeMb * 1024 * 1024;
                const badFormat = [];
                const tooBig = [];
                const accepted = files.filter((file) => {
                    if (allowed.length && !allowed.includes(extensionOf(file.name))) {
                        badFormat.push(file.name);
                        return false;
                    }
                    if (this.maxSizeMb && file.size > maxBytes) {
                        tooBig.push(file.name);
                        return false;
                    }
                    return true;
                });
                if (accepted.length) {
                    this.filter = 'all';
                    this.update({ documents: [...this.state.documents, ...accepted.map((file) => createPendingAttachment(file))] });
                    // Con scroll, los nuevos quedan al fondo: se llevan a la vista.
                    this.$nextTick(() => {
                        const scroller = this.$refs.scroller;
                        if (scroller && this.scrollHeight !== null) scroller.scrollTop = scroller.scrollHeight;
                    });
                }
                if (badFormat.length || tooBig.length) {
                    const lines = [];
                    if (badFormat.length) lines.push(`Formato no permitido: ${badFormat.join(', ')}.`);
                    if (tooBig.length) lines.push(`Superan ${this.maxSizeMb} MB: ${tooBig.join(', ')}.`);
                    if (this.hint) lines.push(`Se aceptan: ${this.hint}.`);
                    showAlert('warning', badFormat.length + tooBig.length === 1 ? 'Archivo no agregado' : 'Archivos no agregados', lines.join(' '), 5000);
                }
            },
            onFileChange(event) {
                this.addFiles(event.target.files);
                event.target.value = '';
            },
            onDrop(event) {
                this.dragging = false;
                this.addFiles(event.dataTransfer?.files);
            },
            onDragOver() {
                if (this.editable) this.dragging = true;
            },
            /** Solo al salir de la grilla (no al pasar entre sus celdas). */
            onDragLeave(event) {
                if (!this.$refs.grid?.contains(event.relatedTarget)) this.dragging = false;
            },

            /** Tipo elegido en la fila: guarda la clasificación; sin vencimiento, sin fechas. */
            setType(document, typeKey) {
                const type = this.types.find((option) => option.id === typeKey) ?? null;
                this.patchDocument(document.key, {
                    formCode: type?.formCode ?? null,
                    categoryCode: type?.categoryCode ?? null,
                    typeCode: type?.typeCode ?? null,
                    ...(type?.hasExpiration ? {} : { issuedAt: null, expiresAt: null }),
                });
            },
            /** Las fechas se piden al subir un documento cuya clasificación vence. */
            showsDates(document) {
                return document.pending && this.editable && !!document.type?.hasExpiration;
            },
            remove(document) {
                if (this.readonly || (this.protectSaved && !document.pending)) return;
                if (document.preview) URL.revokeObjectURL(document.preview);
                const documents = this.state.documents.filter((item) => keyOf(item) !== document.key);
                const removed = document.pending ? this.state.removed : [...this.state.removed, document.uuid];
                this.update({ documents, removed });
            },
            /**
             * «Ver»: una imagen guardada se abre en grande con Fancybox, en galería con
             * las demás imágenes de la lista; otro archivo, en una pestaña nueva.
             */
            view(document) {
                if (!document.url) return;
                if (!isImageAttachment(document)) {
                    window.open(document.url, '_blank', 'noopener');
                    return;
                }
                const images = this.visibleDocuments.filter((item) => item.url && !item.pending && isImageAttachment(item));
                const index = Math.max(0, images.findIndex((item) => keyOf(item) === keyOf(document)));
                Fancybox.show(images.map((item) => ({ src: item.url, type: 'image', caption: item.name })), { startIndex: index });
            },
            thumbnail(document) {
                if (!isImageAttachment(document)) return null;
                return document.preview ?? (document.pending ? null : document.url ?? null);
            },
            sizeLabel(size) {
                const value = Number(size) || 0;
                return value >= 1 ? `${value.toFixed(2)} MB` : `${Math.max(1, Math.round(value * 1024))} KB`;
            },
            icon(extension) {
                const ext = String(extension || '').toLowerCase();
                if (ext === 'pdf') return 'ri-file-pdf-2-line text-danger';
                if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) return 'ri-image-2-line text-info';
                if (['xls', 'xlsx', 'csv'].includes(ext)) return 'ri-file-excel-2-line text-success';
                if (['doc', 'docx'].includes(ext)) return 'ri-file-word-2-line text-primary';
                return 'ri-file-text-line text-muted';
            },
            /** Mide la fila de filtros cada vez que cambia su ancho. */
            observeFilters() {
                const bar = this.$refs.filterBar;
                if (!bar || this.filterObserver) return;
                this.filterObserver = new ResizeObserver(() => this.measureFilters());
                this.filterObserver.observe(bar);
                this.measureFilters();
            },
            unobserveFilters() {
                this.filterObserver?.disconnect();
                this.filterObserver = null;
            },
            /**
             * Cuántos filtros caben en una fila, con las medidas de una copia oculta
             * de todos (y del botón «··· +N», que solo cuenta si algo no cabe).
             */
            measureFilters() {
                const bar = this.$refs.filterBar;
                const measure = this.$refs.filterMeasure;
                if (!bar || !measure) return;
                const style = getComputedStyle(bar);
                const available = bar.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
                const gap = parseFloat(style.columnGap) || 0;
                const widths = Array.from(measure.querySelectorAll('[data-filter]')).map((el) => el.offsetWidth);
                const moreWidth = measure.querySelector('[data-more]')?.offsetWidth ?? 0;
                const total = widths.reduce((sum, width, index) => sum + width + (index ? gap : 0), 0);
                let fitting = widths.length;
                if (total > available) {
                    let used = moreWidth;
                    fitting = 0;
                    for (const width of widths) {
                        if (used + gap + width > available) break;
                        used += gap + width;
                        fitting += 1;
                    }
                }
                if (fitting !== this.fittingFilters) this.fittingFilters = fitting;
                if (!this.filterSplit.hidden.length) this.moreOpen = false;
            },
            selectFilter(key) {
                this.filter = key;
                this.moreOpen = false;
            },
            closeMore(event) {
                if (this.moreOpen && !this.$refs.moreBox?.contains(event.target)) this.moreOpen = false;
            },
            filterClass(filter) {
                if (filter.key === this.filter) return 'btn-primary';
                if (filter.tone === 'danger') return 'btn-soft-danger';
                if (filter.tone === 'warning') return 'btn-soft-warning';
                return 'btn-light';
            },
            formatDate,
        },
    };
</script>

<template>
    <div
        ref="grid"
        class="tp-grid attachments-grid"
        :class="{ 'tp-grid--flush tp-grid--flush-top tp-grid--flush-bottom': flush, 'is-dragging': dragging, 'is-readonly': readonly }"
        @dragenter.prevent="onDragOver"
        @dragover.prevent="onDragOver"
        @dragleave="onDragLeave"
        @drop.prevent="editable && onDrop($event)"
    >

        <!-- Filtros, cuando la lista es larga: una sola fila; lo que no cabe va a «··· +N», como en nómina -->
        <div v-if="showFilters" ref="filterBar" class="attachments-grid__filters" role="tablist" aria-label="Filtrar documentos">
            <button
                v-for="item in filterSplit.shown"
                :key="item.key"
                type="button"
                role="tab"
                class="btn btn-sm rounded-pill attachments-grid__filter"
                :class="filterClass(item)"
                :aria-selected="item.key === filter"
                @click="selectFilter(item.key)"
            >
                {{ item.label }}<span class="badge ms-1" :class="item.key === filter ? 'bg-white text-primary' : 'bg-body text-muted'">{{ item.count }}</span>
            </button>
            <div v-if="filterSplit.hidden.length" ref="moreBox" class="attachments-grid__more">
                <button
                    type="button"
                    class="attachments-grid__more-btn"
                    :aria-expanded="moreOpen ? 'true' : 'false'"
                    :aria-label="`${filterSplit.hidden.length} filtros más`"
                    @click="moreOpen = !moreOpen"
                >
                    <i class="ri-more-line"></i><span>+{{ filterSplit.hidden.length }}</span>
                </button>
                <div v-if="moreOpen" class="attachments-grid__more-menu">
                    <button
                        v-for="item in filterSplit.hidden"
                        :key="item.key"
                        type="button"
                        role="tab"
                        class="btn btn-sm rounded-pill attachments-grid__filter"
                        :class="filterClass(item)"
                        :aria-selected="item.key === filter"
                        @click="selectFilter(item.key)"
                    >
                        {{ item.label }}<span class="badge ms-1 bg-body text-muted">{{ item.count }}</span>
                    </button>
                </div>
            </div>

            <!-- Copia oculta para medir cuántos caben -->
            <div ref="filterMeasure" class="attachments-grid__measure" aria-hidden="true">
                <span v-for="item in filters" :key="item.key" data-filter class="btn btn-sm rounded-pill attachments-grid__filter">
                    {{ item.label }}<span class="badge ms-1">{{ item.count }}</span>
                </span>
                <span data-more class="attachments-grid__more-btn"><i class="ri-more-line"></i><span>+{{ filters.length }}</span></span>
            </div>
        </div>

        <!-- Sin documentos: la grilla entera es la zona de carga -->
        <div
            v-if="!documents.length"
            class="attachments-grid__empty"
            :class="{ 'is-editable': editable }"
            :role="editable ? 'button' : undefined"
            :tabindex="editable ? 0 : undefined"
            @click="pick"
            @keydown.enter.prevent="pick"
        >
            <template v-if="readonly">
                <!-- Ficha: aviso con más presencia, la lista ocupa toda la tarjeta -->
                <span class="attachments-grid__empty-badge" aria-hidden="true"><i class="ri-folder-open-line"></i></span>
                <p class="attachments-grid__empty-heading">Sin documentos</p>
                <p class="attachments-grid__empty-hint">Aún no se han cargado documentos. Puede subirlos desde Editar.</p>
            </template>
            <template v-else>
                <i class="ri-upload-cloud-2-line" aria-hidden="true"></i>
                <p v-if="editable" class="attachments-grid__empty-title">Arrastre los archivos aquí o haga clic para seleccionarlos</p>
                <p v-else class="attachments-grid__empty-title">Sin documentos.</p>
                <p v-if="editable && hint" class="attachments-grid__empty-hint">{{ hint }}</p>
            </template>
        </div>

        <div
            v-else
            ref="scroller"
            class="tp-grid__scroller attachments-grid__scroller"
            :class="{ 'is-scrolling': scrollHeight !== null }"
            :style="scrollHeight !== null ? { maxHeight: `${scrollHeight}px` } : null"
        >
            <table class="tp-grid__table attachments-grid__table">
                <colgroup>
                    <col :style="{ width: flush ? 'calc(var(--tp-grid-gutter) + 32px)' : '48px' }">
                    <col>
                    <col v-if="hasCatalog" :style="{ width: '28%' }">
                    <col :style="{ width: hasCatalog ? '26%' : '40%' }">
                    <col v-if="columns > 3 + (hasCatalog ? 1 : 0)" :style="{ width: flush ? 'calc(var(--tp-grid-gutter) + 96px)' : '112px' }">
                </colgroup>
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th>
                            Archivo
                            <i
                                class="ri-information-line attachments-grid__count"
                                tabindex="0"
                                v-tooltip="countLabel"
                                :aria-label="countLabel"
                            ></i>
                        </th>
                        <th v-if="hasCatalog">Clasificación</th>
                        <th>Detalle</th>
                        <th v-if="columns > 3 + (hasCatalog ? 1 : 0)" class="text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <template v-for="(document, index) in visibleDocuments" :key="document.key">
                        <tr :class="{ 'has-subrow': showsDates(document) }">
                            <td class="tp-grid__index">{{ index + 1 }}</td>

                            <!-- Archivo -->
                            <td>
                                <div class="d-flex align-items-center gap-2 attachments-grid__file">
                                    <button v-if="thumbnail(document) && document.url && !document.pending" type="button" class="attachments-grid__thumb-btn flex-shrink-0" title="Ver imagen" aria-label="Ver imagen" @click="view(document)">
                                        <img :src="thumbnail(document)" alt="" class="attachments-grid__thumb rounded">
                                    </button>
                                    <img v-else-if="thumbnail(document)" :src="thumbnail(document)" alt="" class="attachments-grid__thumb rounded flex-shrink-0">
                                    <span v-else class="attachments-grid__icon flex-shrink-0"><i :class="icon(document.extension)"></i></span>
                                    <div class="attachments-grid__name">
                                        <p class="mb-0 text-truncate fw-medium" tabindex="0" v-tooltip="document.name">{{ document.name }}</p>
                                        <p class="mb-0 text-truncate attachments-grid__meta">
                                            {{ sizeLabel(document.size) }} ·
                                            <span :class="{ 'attachments-grid__pending': document.pending }">{{ document.pending ? 'Por subir' : 'Guardado' }}</span>
                                            <span v-if="document.expiresAt" :class="{ 'text-danger': document.expiry === 'expired', 'text-warning': document.expiry === 'expiring' }">
                                                · {{ document.expiry === 'expired' ? 'Vencido' : 'Vence' }} {{ formatDate(document.expiresAt) }}
                                            </span>
                                            <i v-if="document.isPrivate" class="ri-lock-line ms-1" title="Privado"></i>
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <!-- Clasificación -->
                            <template v-if="hasCatalog">
                                <td v-if="document.pending && editable" class="is-field">
                                    <Select2
                                        :model-value="document.typeKey"
                                        :options="types"
                                        value-field="id"
                                        text-field="description"
                                        group-field="group"
                                        placeholder="Seleccione Clasificación"
                                        @update:model-value="setType(document, $event)"
                                    />
                                </td>
                                <td v-else :title="document.classification ? `${document.classification.category} · ${document.classification.type}` : ''">
                                    <span v-if="document.classification" class="d-block text-truncate">{{ document.classification.type }}</span>
                                    <span v-else class="text-muted">Sin clasificar</span>
                                </td>
                            </template>

                            <!-- Detalle -->
                            <td v-if="document.pending && editable" class="is-field">
                                <input
                                    :value="document.description ?? ''"
                                    type="text"
                                    maxlength="255"
                                    class="form-control"
                                    placeholder="Detalles o referencias"
                                    aria-label="Detalle"
                                    @input="patchDocument(document.key, { description: $event.target.value || null })"
                                >
                            </td>
                            <td v-else>
                                <span v-if="document.description" class="d-block text-truncate" :title="document.description">{{ document.description }}</span>
                                <span v-else class="text-muted">—</span>
                            </td>

                            <!-- Acciones: ver, descargar y quitar -->
                            <td v-if="columns > 3 + (hasCatalog ? 1 : 0)" class="text-center">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <a v-if="document.url && !document.pending" :href="document.url" target="_blank" rel="noopener" class="attachments-grid__action" title="Ver documento" aria-label="Ver documento" @click.prevent="view(document)">
                                        <i class="ri-eye-line"></i>
                                    </a>
                                    <a v-if="downloadable && document.url && !document.pending" :href="document.url" :download="document.name || ''" target="_blank" rel="noopener" class="attachments-grid__action" title="Descargar documento" aria-label="Descargar documento">
                                        <i class="ri-download-2-line"></i>
                                    </a>
                                    <button v-if="!readonly && (document.pending || !protectSaved)" type="button" class="tp-grid__remove" :disabled="disabled" title="Quitar documento" aria-label="Quitar documento" @click="remove(document)">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Vigencia, si la clasificación vence -->
                        <tr v-if="showsDates(document)" class="attachments-grid__subrow">
                            <td></td>
                            <td :colspan="columns - 1">
                                <div class="attachments-grid__dates">
                                    <span class="attachments-grid__dates-label"><i class="ri-calendar-line me-1"></i>Vigencia</span>
                                    <label class="attachments-grid__date">
                                        <span>Expedición</span>
                                        <DateField :model-value="document.issuedAt ?? ''" small @update:model-value="patchDocument(document.key, { issuedAt: $event || null })" />
                                    </label>
                                    <label class="attachments-grid__date">
                                        <span>Vencimiento<span class="text-danger ms-1">*</span></span>
                                        <DateField
                                            :model-value="document.expiresAt ?? ''"
                                            :min="document.issuedAt || null"
                                            :invalid="!document.expiresAt"
                                            small
                                            @update:model-value="patchDocument(document.key, { expiresAt: $event || null })"
                                        />
                                    </label>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr v-if="!visibleDocuments.length">
                        <td :colspan="columns" class="attachments-grid__none">Ningún documento en este filtro.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pie: subir, con al menos un documento (sin ninguno, la acción va en el vacío) -->
        <div v-if="!readonly && documents.length" class="tp-grid__foot">
            <button type="button" class="tp-grid__foot-btn" :disabled="disabled" :title="hint" @click="pick">
                <i class="ri-add-line"></i> Subir archivos
            </button>
        </div>
        <input v-if="!readonly" ref="input" type="file" class="d-none" multiple :accept="accept || undefined" @change="onFileChange">

        <!-- Al arrastrar archivos sobre la grilla -->
        <div v-if="dragging" class="attachments-grid__overlay" aria-hidden="true">
            <i class="ri-upload-cloud-2-line"></i>
            <span>Suelte los archivos para agregarlos</span>
        </div>
    </div>
</template>

<style scoped>
/* Ocupa el alto que le dé su contenedor (en `tabs`, toda la tarjeta). */
.attachments-grid {
    position: relative;
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}

.attachments-grid__filters {
    position: relative;
    /* Nunca más ancha que la grilla: lo que no cabe va a «··· +N». */
    min-width: 0;
    max-width: 100%;
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 0.25rem;
    padding: 10px 16px;
    border-bottom: 1px solid var(--vz-border-color);
}

.tp-grid--flush .attachments-grid__filters {
    padding-inline: var(--tp-grid-gutter);
}

.attachments-grid__filter {
    flex: none;
    white-space: nowrap;
}

/* Copia para medir: caja de ancho cero (no desborda la página); cada pieza
   conserva su ancho natural. */
.attachments-grid__measure {
    position: absolute;
    top: 0;
    left: 0;
    display: flex;
    width: 0;
    height: 0;
    overflow: hidden;
    visibility: hidden;
    pointer-events: none;
    white-space: nowrap;
}

.attachments-grid__measure > * {
    flex: none;
}

/* «··· +N» y su menú, como los filtros de nómina (FilterBar de Iris). */
.attachments-grid__more {
    position: relative;
    flex: none;
}

.attachments-grid__more-btn {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 4px 8px;
    border: 1px solid var(--vz-border-color);
    border-radius: var(--vz-border-radius, 0.25rem);
    background: var(--vz-light);
    font-size: 12px;
    font-weight: 600;
    color: var(--vz-secondary-color);
    white-space: nowrap;
    cursor: pointer;
    transition: border-color 0.12s, color 0.12s;
}

.attachments-grid__more-btn:hover,
.attachments-grid__more-btn[aria-expanded='true'] {
    border-color: var(--vz-primary);
    color: var(--vz-primary);
}

.attachments-grid__more-menu {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    z-index: 1000;
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    min-width: 220px;
    max-width: 360px;
    max-height: 248px;
    padding: 8px;
    overflow-y: auto;
    border: 1px solid var(--vz-border-color);
    border-radius: var(--vz-border-radius, 0.25rem);
    background: var(--vz-secondary-bg, var(--vz-card-bg));
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
}

/* Miniatura de una imagen guardada: se abre en grande al tocarla. */
.attachments-grid__thumb-btn {
    padding: 0;
    border: 0;
    background: none;
    border-radius: var(--vz-border-radius, 0.25rem);
    cursor: zoom-in;
}

/* De solo lectura no hay pie («Subir archivos») que cierre la tabla: la última fila
   conserva su línea inferior. */
.attachments-grid.is-readonly .tp-grid__table tbody tr:last-child td {
    border-bottom: 1px solid var(--vz-border-color);
}

/* Vacío: la grilla es la zona de carga, centrada en el alto disponible. */
.attachments-grid__empty {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--vz-secondary-color);
}

.attachments-grid__empty.is-editable {
    cursor: pointer;
    transition: background-color 0.15s ease;
}

.attachments-grid__empty.is-editable:hover,
.attachments-grid__empty.is-editable:focus-visible {
    background-color: rgba(var(--vz-primary-rgb), 0.04);
    outline: none;
}

.attachments-grid__empty > i {
    font-size: 1.75rem;
    line-height: 1;
    margin-bottom: 0.5rem;
    color: var(--vz-primary);
}

.attachments-grid__empty-title {
    margin: 0 0 0.25rem;
    font-size: 0.8125rem;
    color: var(--vz-body-color);
}

.attachments-grid__empty-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 4.5rem;
    height: 4.5rem;
    margin-bottom: 1rem;
    border-radius: 50%;
    background-color: var(--vz-primary-bg-subtle);
    color: var(--vz-primary);
    font-size: 2rem;
}

.attachments-grid__empty-heading {
    margin: 0 0 0.25rem;
    font-size: 1rem;
    font-weight: 600;
    color: var(--vz-heading-color, var(--vz-body-color));
}

.attachments-grid__empty-hint {
    margin: 0;
    font-size: 0.75rem;
}

/* En pantallas angostas la tabla se desplaza a lo ancho (los desplegables de
   Select2 y del calendario se abren en el body, no quedan recortados). */
@media (max-width: 767.98px) {
    .attachments-grid__scroller {
        overflow-x: auto;
    }

    .attachments-grid__table {
        min-width: 44rem;
    }
}

.attachments-grid__file,
.attachments-grid__name {
    min-width: 0;
}

.attachments-grid__name {
    font-size: 0.8125rem;
}

.attachments-grid__count {
    margin-left: 0.25rem;
    font-size: 0.875rem;
    vertical-align: middle;
    color: var(--vz-secondary-color);
    cursor: help;
}

.attachments-grid__meta {
    font-size: 0.75rem;
    color: var(--vz-secondary-color);
}

.attachments-grid__pending {
    color: var(--vz-primary);
}

.attachments-grid__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border-radius: var(--vz-border-radius, 0.25rem);
    background: var(--vz-light);
    font-size: 1rem;
}

.attachments-grid__thumb {
    width: 2rem;
    height: 2rem;
    object-fit: cover;
}

/* La fila con sub-fila de fechas no lleva línea entre las dos. */
.attachments-grid__table tr.has-subrow td {
    border-bottom: 0;
}

.attachments-grid__subrow td {
    padding-top: 0;
    background: transparent;
}

.attachments-grid__table tbody tr.attachments-grid__subrow:hover {
    background: transparent;
}

.attachments-grid__subrow td + td {
    border-left: 0;
}

.attachments-grid__dates {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem 1rem;
    padding: 0.5rem 0.75rem;
    border-radius: var(--vz-border-radius, 0.25rem);
    background: var(--vz-light);
}

.attachments-grid__dates-label {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--vz-secondary-color);
}

.attachments-grid__date {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin: 0;
    font-size: 0.75rem;
    color: var(--vz-secondary-color);
}

.attachments-grid__date :deep(.form-control) {
    width: 10rem;
}

.attachments-grid__none {
    padding: 1.5rem !important;
    text-align: center;
    font-size: 0.8125rem;
    color: var(--vz-secondary-color);
}

/* Ver en gris; quitar en rojo (tp-grid__remove). */
.attachments-grid__action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1.75rem;
    height: 1.75rem;
    padding: 0;
    border: 0;
    border-radius: var(--vz-border-radius, 0.25rem);
    background: transparent;
    font-size: 1rem;
    color: var(--vz-secondary-color);
    cursor: pointer;
}

.attachments-grid__action:hover {
    color: var(--vz-body-color);
    background-color: var(--vz-light);
}

.attachments-grid .tp-grid__remove {
    width: 1.75rem;
    height: 1.75rem;
    font-size: 1rem;
}

/* Arrastrando archivos encima. */
.attachments-grid__overlay {
    position: absolute;
    inset: 0;
    z-index: 5;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    border: 1px dashed var(--vz-primary);
    background: rgba(var(--vz-primary-rgb), 0.08);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--vz-primary);
    pointer-events: none;
}

.attachments-grid__overlay i {
    font-size: 1.75rem;
    line-height: 1;
}
</style>
