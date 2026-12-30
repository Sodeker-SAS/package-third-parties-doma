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
        emits: ['update:attachments'],
        props: {
            /** Estado de adjuntos: `{ avatar, signature, documents, removed }`, o null. */
            attachments: { type: Object, default: null },
            /** Nombre que se va diligenciando. */
            name: { type: String, default: '' },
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
            /** La foto y la firma guardadas no se cambian ni se quitan; si faltan, se suben. */
            protectSaved: { type: Boolean, default: false },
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
                if (!this.disabled && !this.isProtected(kind)) this.$refs[`${kind}Input`]?.click();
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
                if (!this.disabled && this.hasMedia) this.set(kind, event.dataTransfer?.files?.[0]);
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
                @dragover.prevent="hasMedia && !disabled && (dragging = 'avatar')"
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
                <template v-if="hasMedia">
                    <button
                        v-if="!avatarProtected"
                        type="button"
                        class="third-party-profile__camera btn btn-primary btn-icon rounded-circle position-absolute end-0 bottom-0"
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

            <h5 class="mt-3 mb-1 third-party-profile__name" :class="{ 'text-muted': !name.trim() }">{{ name.trim() || '—' }}</h5>
            <p class="text-muted mb-0">{{ summary || 'Sin identificación' }}</p>
            <div class="mt-3 d-flex justify-content-center">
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
            v-if="hasMedia"
            class="third-party-profile__signature"
            @dragover.prevent="!disabled && (dragging = 'signature')"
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
            <p v-if="signature" class="fs-12 mb-0 mt-1 text-center">
                <span class="text-muted">Firma</span>
                <template v-if="!signatureProtected">
                    <span class="text-muted mx-1">·</span>
                    <button type="button" class="btn btn-link p-0 fs-12 align-baseline text-decoration-none" :disabled="disabled" @click="pick('signature')">Cambiar</button>
                    <span class="text-muted mx-1">·</span>
                    <button type="button" class="btn btn-link link-danger p-0 fs-12 align-baseline text-decoration-none" :disabled="disabled" @click="clear('signature')">Quitar</button>
                </template>
            </p>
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

.third-party-profile__camera {
    width: 2rem;
    height: 2rem;
    font-size: 0.875rem;
    border: 2px solid var(--vz-card-bg, #fff);
}

.third-party-profile__menu {
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    margin-top: 0.25rem;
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

.third-party-profile__signature-img {
    max-width: 100%;
    max-height: 3.5rem;
    object-fit: contain;
}
</style>
