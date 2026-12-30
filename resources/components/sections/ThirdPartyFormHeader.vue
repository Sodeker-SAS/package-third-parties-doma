<script>
    import { createPendingAttachment } from '../../utils/thirdPartyAttachments.js';
    import { thirdPartyInitials } from '../../utils/thirdPartyDisplay.js';
    import { Fancybox } from '@fancyapps/ui/dist/fancybox/';
    import '@fancyapps/ui/dist/fancybox/fancybox.css';

    const ACCEPT = 'image/png,image/jpeg,image/webp';

    /**
     * Perfil del formulario de tercero, en la columna lateral: foto, nombre,
     * identificación y tipos arriba, centrados; en medio el slot por defecto (el
     * menú de secciones, que se desplaza solo si no cabe) y la firma abajo. Se ve
     * en todas las pestañas.
     *
     * Los tipos se pintan como etiquetas (`types`); el slot `types` los reemplaza,
     * p. ej. por `ThirdPartyTypesPicker` para marcarlos y quitarlos ahí.
     *
     * Con `attachments` (estado de adjuntos, `v-model:attachments`) la foto y la
     * firma se editan aquí: el botón de cámara sube o cambia la foto y abre un menú
     * para quitarla; el recuadro de la firma la sube o la cambia, y debajo está
     * «Quitar». Las dos aceptan soltar la imagen. Cada una es única: elegir otra la
     * reemplaza al guardar y quitarla la retira. Sin `attachments` solo se ve la
     * información del tercero.
     *
     * Con imagen, el clic en la foto o en la firma la abre en grande (Fancybox,
     * como los adjuntos de Iris); la firma se cambia con «Cambiar», debajo.
     */
    export default {
        name: 'ThirdPartyFormHeader',
        emits: ['update:attachments', 'update:status'],
        props: {
            /** Estado de adjuntos: `{ avatar, signature, documents, removed }`, o null. */
            attachments: { type: Object, default: null },
            /** Nombre que se va diligenciando. */
            name: { type: String, default: '' },
            /** Lo que se ve mientras no hay nombre. */
            emptyName: { type: String, default: '—' },
            /**
             * Iniciales del avatar sin foto. Null: las dos primeras palabras de `name`
             * (razón social o nombre libre). La persona natural manda las de su primer
             * nombre y su primer apellido.
             */
            initials: { type: String, default: null },
            /** Línea bajo el nombre: número de identificación (con DV si aplica). */
            summary: { type: String, default: '' },
            /** Descripciones de los tipos tercero marcados (sin el slot `types`). */
            types: { type: Array, default: () => [] },
            disabled: { type: Boolean, default: false },
            /**
             * Estado del tercero: píldora sobre el borde inferior de la foto («Activo»
             * en verde, «Inactivo» en gris) que se toca para cambiarlo. Null: sin píldora.
             */
            status: { type: Boolean, default: null },
            statusDisabled: { type: Boolean, default: false },
            /** La foto y la firma guardadas no se cambian ni se quitan; si faltan, se suben. */
            protectSaved: { type: Boolean, default: false },
            /**
             * Ficha de solo lectura: la foto y la firma solo se ven (sin cámara, sin
             * Cambiar / Quitar) y, sin firma, no se pinta su recuadro.
             */
            readonly: { type: Boolean, default: false },
        },
        data() {
            return { accept: ACCEPT, dragging: null, avatarMenu: false };
        },
        computed: {
            hasMedia() {
                return this.attachments !== null;
            },
            avatar() {
                return this.attachments?.avatar ?? null;
            },
            signature() {
                return this.attachments?.signature ?? null;
            },
            avatarProtected() {
                return this.isProtected('avatar');
            },
            signatureProtected() {
                return this.isProtected('signature');
            },
            statusLabel() {
                const current = this.status ? 'Activo' : 'Inactivo';
                if (this.statusDisabled) return current;
                return `${current} · clic para ${this.status ? 'inactivar' : 'activar'}`;
            },
            avatarInitials() {
                if (this.initials !== null) return this.initials;
                return this.name.trim() ? thirdPartyInitials(this.name) : '';
            },
        },
        mounted() {
            document.addEventListener('click', this.closeAvatarMenu);
        },
        beforeUnmount() {
            document.removeEventListener('click', this.closeAvatarMenu);
        },
        methods: {
            /** Foto o firma guardada que no se puede cambiar ni quitar. */
            isProtected(kind) {
                const current = this.attachments?.[kind];
                return this.protectSaved && !!current && !current.pending;
            },
            pick(kind) {
                this.avatarMenu = false;
                if (!this.readonly && !this.disabled && !this.isProtected(kind)) this.$refs[`${kind}Input`]?.click();
            },
            /** Cámara: sin foto la sube; con foto abre el menú Cambiar / Quitar. */
            onCameraClick() {
                if (this.disabled || this.avatarProtected) return;
                if (this.avatar) this.avatarMenu = !this.avatarMenu;
                else this.pick('avatar');
            },
            closeAvatarMenu(event) {
                if (this.avatarMenu && !this.$refs.avatarBox?.contains(event.target)) this.avatarMenu = false;
            },
            set(kind, file) {
                if (!file || !file.type.startsWith('image/') || this.isProtected(kind)) return;
                const current = this.attachments[kind];
                const removed = current && !current.pending ? [...this.attachments.removed, current.uuid] : this.attachments.removed;
                this.$emit('update:attachments', { ...this.attachments, [kind]: createPendingAttachment(file, kind), removed });
            },
            onFileChange(kind, event) {
                this.set(kind, event.target.files?.[0]);
                event.target.value = '';
            },
            onDrop(kind, event) {
                this.dragging = null;
                if (!this.readonly && !this.disabled && this.hasMedia) this.set(kind, event.dataTransfer?.files?.[0]);
            },
            /** Abre la foto o la firma en grande. */
            view(kind) {
                const url = this.attachments?.[kind]?.url;
                if (!url) return;
                const label = kind === 'avatar' ? 'Foto' : 'Firma';
                const name = this.name.trim();
                Fancybox.show([{ src: url, type: 'image', caption: name ? `${label} · ${name}` : label }]);
            },
            clear(kind) {
                this.avatarMenu = false;
                const current = this.attachments?.[kind];
                if (this.disabled || !current || this.isProtected(kind)) return;
                const removed = current.pending ? this.attachments.removed : [...this.attachments.removed, current.uuid];
                this.$emit('update:attachments', { ...this.attachments, [kind]: null, removed });
            },
        },
    };
</script>

<template>
    <div class="third-party-profile">
        <!-- Foto, nombre, identificación y tipos -->
        <div class="third-party-profile__head">
            <div
                ref="avatarBox"
                class="position-relative flex-shrink-0 third-party-profile__avatar-box"
                @dragover.prevent="hasMedia && !disabled && !readonly && (dragging = 'avatar')"
                @dragleave.prevent="dragging = null"
                @drop.prevent="onDrop('avatar', $event)"
            >
                <div class="avatar-lg rounded-circle" :class="{ 'third-party-profile__avatar-drop': dragging === 'avatar' }">
                    <button
                        v-if="avatar?.url"
                        type="button"
                        class="third-party-profile__zoom rounded-circle w-100 h-100 p-0 border-0"
                        title="Ver Foto"
                        aria-label="Ver Foto"
                        @click="view('avatar')"
                    >
                        <img :src="avatar.url" alt="Foto" class="rounded-circle w-100 h-100 third-party-profile__avatar">
                    </button>
                    <div v-else class="avatar-title rounded-circle bg-primary-subtle text-primary fs-24 fw-semibold">
                        <template v-if="avatarInitials">{{ avatarInitials }}</template>
                        <i v-else class="ri-user-3-line"></i>
                    </div>
                </div>
                <!-- Estado: píldora sobre el borde inferior de la foto; se toca para cambiarlo -->
                <button
                    v-if="status !== null"
                    type="button"
                    class="third-party-profile__status position-absolute"
                    :class="status ? 'is-active' : 'is-inactive'"
                    :disabled="statusDisabled"
                    :title="statusLabel"
                    :aria-label="statusLabel"
                    :aria-pressed="status ? 'true' : 'false'"
                    @click="$emit('update:status', !status)"
                >
                    <span class="third-party-profile__status-dot" aria-hidden="true"></span>{{ status ? 'Activo' : 'Inactivo' }}
                </button>
                <template v-if="hasMedia && !readonly">
                    <button
                        v-if="!avatarProtected"
                        type="button"
                        class="third-party-profile__camera btn btn-primary btn-icon rounded-circle position-absolute end-0 top-0"
                        :disabled="disabled"
                        :title="avatar ? 'Foto' : 'Subir Foto'"
                        :aria-label="avatar ? 'Foto' : 'Subir Foto'"
                        :aria-expanded="avatarMenu ? 'true' : 'false'"
                        @click.stop="onCameraClick"
                    >
                        <i class="ri-camera-fill"></i>
                    </button>
                    <div v-if="avatarMenu" class="dropdown-menu show third-party-profile__menu">
                        <button type="button" class="dropdown-item" @click="pick('avatar')">
                            <i class="ri-upload-2-line align-bottom text-muted me-2"></i>Cambiar Foto
                        </button>
                        <button type="button" class="dropdown-item text-danger" @click="clear('avatar')">
                            <i class="ri-delete-bin-line align-bottom me-2"></i>Quitar Foto
                        </button>
                    </div>
                    <input ref="avatarInput" type="file" class="d-none" :accept="accept" @change="onFileChange('avatar', $event)">
                </template>
            </div>

            <h5 class="mb-1 third-party-profile__name" :class="[status !== null ? 'mt-4' : 'mt-3', { 'text-muted': !name.trim() }]">{{ name.trim() || emptyName }}</h5>
            <p class="text-muted mb-0">{{ summary || 'Sin identificación' }}</p>
            <!-- Todo el ancho del perfil y sin crecer con su contenido: los tipos van en una fila -->
            <div class="mt-3 d-flex justify-content-center w-100 third-party-profile__types">
                <slot name="types">
                    <div class="d-flex flex-wrap justify-content-center gap-1">
                        <span v-for="type in types" :key="type" class="badge bg-primary-subtle text-primary">{{ type }}</span>
                        <span v-if="!types.length" class="badge bg-light text-muted">Tercero Base</span>
                    </div>
                </slot>
            </div>
        </div>

        <!-- Menú de secciones -->
        <div v-if="$slots.default" class="third-party-profile__body">
            <slot />
        </div>

        <!-- Firma -->
        <div
            v-if="hasMedia && (!readonly || signature?.url)"
            class="third-party-profile__signature"
            @dragover.prevent="!disabled && !readonly && (dragging = 'signature')"
            @dragleave.prevent="dragging = null"
            @drop.prevent="onDrop('signature', $event)"
        >
            <button
                type="button"
                class="third-party-profile__signature-box border border-dashed rounded bg-light d-flex align-items-center justify-content-center w-100 p-2"
                :class="{ 'third-party-profile__drop': dragging === 'signature', 'third-party-profile__zoom': signature?.url }"
                :disabled="!signature?.url && (disabled || signatureProtected)"
                :title="signature?.url ? 'Ver Firma' : 'Subir Firma'"
                @click="signature?.url ? view('signature') : pick('signature')"
            >
                <img v-if="signature?.url" :src="signature.url" alt="Firma" class="third-party-profile__signature-img">
                <span v-else class="text-center">
                    <span class="d-block text-primary fw-medium"><i class="ri-quill-pen-line fs-16 align-middle me-1"></i>Subir Firma</span>
                    <span class="d-block fs-12 text-muted">Imagen de la firma</span>
                </span>
            </button>
            <div v-if="signature && !signatureProtected && !readonly" class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-sm btn-light flex-fill third-party-profile__signature-btn" :disabled="disabled" @click="pick('signature')">
                    <i class="ri-upload-2-line align-bottom me-1"></i>Cambiar
                </button>
                <button type="button" class="btn btn-sm btn-light flex-fill third-party-profile__signature-btn third-party-profile__signature-btn--danger" :disabled="disabled" @click="clear('signature')">
                    <i class="ri-delete-bin-line align-bottom me-1"></i>Quitar
                </button>
            </div>
            <input ref="signatureInput" type="file" class="d-none" :accept="accept" @change="onFileChange('signature', $event)">
        </div>
    </div>
</template>

<style scoped>
/* Columna: el perfil y la firma quedan fijos y el menú toma el alto que sobra. */
.third-party-profile {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    min-height: 0;
}

.third-party-profile__head {
    flex: none;
    margin: 0 1rem;
    padding: 1.5rem 0.5rem 1rem;
    border-bottom: 1px solid var(--vz-border-color);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.third-party-profile__types {
    min-width: 0;
}

.third-party-profile__types > :slotted(*) {
    min-width: 0;
}

.third-party-profile__name {
    overflow-wrap: anywhere;
    text-wrap: balance;
}

/* El menú se desplaza por dentro (FormNav): aquí solo toma el alto que sobra. */
.third-party-profile__body {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
}

.third-party-profile__signature {
    flex: none;
    padding: 1rem;
    border-top: 1px dashed var(--vz-border-color);
}

.third-party-profile__avatar {
    object-fit: cover;
}

.third-party-profile__zoom {
    display: block;
    background: none;
    cursor: zoom-in;
}

.third-party-profile__avatar-drop {
    outline: 2px dashed var(--vz-primary);
    outline-offset: 3px;
}

.third-party-profile__status {
    left: 50%;
    bottom: 0;
    z-index: 2;
    transform: translate(-50%, 45%);
    white-space: nowrap;
    box-shadow: 0 0 0 2px var(--vz-card-bg, #fff);
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.2rem 0.65rem;
    border: 1px solid transparent;
    border-radius: 50rem;
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1.25;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.third-party-profile__status-dot {
    width: 0.45rem;
    height: 0.45rem;
    border-radius: 50%;
    background-color: currentColor;
}

.third-party-profile__status.is-active {
    background-color: var(--vz-success-bg-subtle);
    color: var(--vz-success-text-emphasis);
}

.third-party-profile__status.is-inactive {
    background-color: var(--vz-light);
    color: var(--vz-secondary-color);
}

.third-party-profile__status:not(:disabled):hover {
    border-color: currentColor;
}

.third-party-profile__status:disabled {
    cursor: default;
    opacity: 1;
}

.third-party-profile__camera {
    width: 2rem;
    height: 2rem;
    font-size: 0.875rem;
    border: 2px solid var(--vz-card-bg, #fff);
}

.third-party-profile__menu {
    top: 2.25rem;
    left: 100%;
    margin-left: -1.5rem;
}

.third-party-profile__signature-box {
    min-height: 4rem;
    color: inherit;
}

.third-party-profile__signature-box:not(:disabled):hover,
.third-party-profile__drop {
    border-color: var(--vz-primary) !important;
    background-color: var(--vz-primary-bg-subtle) !important;
}

/* Cambiar / Quitar bajo la firma: neutros, toman el color de su acción al pasar. */
.third-party-profile__signature-btn {
    font-size: 0.75rem;
    color: var(--vz-secondary-color);
}

.third-party-profile__signature-btn:not(:disabled):hover {
    color: var(--vz-primary);
    background-color: var(--vz-primary-bg-subtle);
    border-color: transparent;
}

.third-party-profile__signature-btn--danger:not(:disabled):hover {
    color: var(--vz-danger);
    background-color: var(--vz-danger-bg-subtle);
}

.third-party-profile__signature-img {
    max-width: 100%;
    max-height: 3.5rem;
    object-fit: contain;
}
</style>
