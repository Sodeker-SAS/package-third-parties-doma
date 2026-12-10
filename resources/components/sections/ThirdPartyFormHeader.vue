<script>
    import { createPendingAttachment } from '../../utils/thirdPartyAttachments.js';
    import { thirdPartyInitials } from '../../utils/thirdPartyDisplay.js';

    const ACCEPT = 'image/png,image/jpeg,image/webp';

    /**
     * Encabezado del formulario de tercero, con la misma cara que el de la ficha:
     * foto, nombre, identificación y tipos, y la firma a la derecha. Se ve en todas
     * las pestañas.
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
     * El slot `status` va alineado a la derecha, a la izquierda de la firma (p. ej.
     * el switch Estado, que aplica a todas las pestañas).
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
            /** Línea bajo el nombre: tipo y número de identificación. */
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
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <!-- Foto -->
            <div
                ref="avatarBox"
                class="position-relative flex-shrink-0"
                @dragover.prevent="hasMedia && !disabled && (dragging = 'avatar')"
                @dragleave.prevent="dragging = null"
                @drop.prevent="onDrop('avatar', $event)"
            >
                <div class="avatar-md rounded-circle" :class="{ 'third-party-form-header__avatar-drop': dragging === 'avatar' }">
                    <img v-if="avatar?.url" :src="avatar.url" alt="Foto" class="rounded-circle w-100 h-100 third-party-form-header__avatar">
                    <div v-else class="avatar-title rounded-circle bg-primary-subtle text-primary fs-20 fw-semibold">
                        <template v-if="avatarInitials">{{ avatarInitials }}</template>
                        <i v-else class="ri-user-3-line"></i>
                    </div>
                </div>
                <template v-if="hasMedia">
                    <button
                        v-if="!avatarProtected"
                        type="button"
                        class="third-party-form-header__camera btn btn-light btn-icon rounded-circle shadow-sm position-absolute end-0 bottom-0"
                        :disabled="disabled"
                        :title="avatar ? 'Foto' : 'Subir Foto'"
                        :aria-label="avatar ? 'Foto' : 'Subir Foto'"
                        :aria-expanded="avatarMenu ? 'true' : 'false'"
                        @click.stop="onCameraClick"
                    >
                        <i class="ri-camera-fill"></i>
                    </button>
                    <div v-if="avatarMenu" class="dropdown-menu show third-party-form-header__menu">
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

            <!-- Nombre, identificación y tipos -->
            <div class="flex-grow-1 third-party-form-header__info">
                <h5 class="mb-1 text-truncate" :class="{ 'text-muted': !name.trim() }">{{ name.trim() || 'Sin nombre' }}</h5>
                <p class="text-muted mb-2 text-truncate">{{ summary || 'Sin identificación' }}</p>
                <slot name="types">
                    <div class="d-flex flex-wrap gap-1">
                        <span v-for="type in types" :key="type" class="badge bg-primary-subtle text-primary">{{ type }}</span>
                        <span v-if="!types.length" class="badge bg-light text-muted">Tercero Base</span>
                    </div>
                </slot>
            </div>

            <!-- Estado u otra acción global, a la izquierda de la firma -->
            <div v-if="$slots.status" class="flex-shrink-0">
                <slot name="status" />
            </div>

            <!-- Firma -->
            <div
                v-if="hasMedia"
                class="third-party-form-header__signature flex-shrink-0 text-center"
                @dragover.prevent="!disabled && (dragging = 'signature')"
                @dragleave.prevent="dragging = null"
                @drop.prevent="onDrop('signature', $event)"
            >
                <button
                    type="button"
                    class="third-party-form-header__signature-box border border-dashed rounded bg-light d-flex align-items-center justify-content-center w-100 p-2"
                    :class="{ 'third-party-form-header__drop': dragging === 'signature' }"
                    :disabled="disabled || signatureProtected"
                    :title="signature ? 'Cambiar Firma' : 'Subir Firma'"
                    @click="pick('signature')"
                >
                    <img v-if="signature?.url" :src="signature.url" alt="Firma" class="third-party-form-header__signature-img">
                    <span v-else class="text-muted fs-12">
                        <i class="ri-quill-pen-line fs-18 align-middle me-1"></i>Subir Firma
                    </span>
                </button>
                <p class="fs-12 mb-0 mt-1">
                    <span class="text-muted">Firma</span>
                    <template v-if="signature && !signatureProtected">
                        <span class="text-muted mx-1">·</span>
                        <button type="button" class="btn btn-link link-danger p-0 fs-12 align-baseline" :disabled="disabled" @click="clear('signature')">Quitar</button>
                    </template>
                </p>
                <input ref="signatureInput" type="file" class="d-none" :accept="accept" @change="onFileChange('signature', $event)">
            </div>
        </div>
    </div>
</template>

<style scoped>
.third-party-form-header__avatar {
    object-fit: cover;
}

.third-party-form-header__avatar-drop {
    outline: 2px dashed var(--vz-primary);
    outline-offset: 3px;
}

.third-party-form-header__info {
    min-width: 0;
}

.third-party-form-header__camera {
    width: 1.75rem;
    height: 1.75rem;
    font-size: 0.8125rem;
}

.third-party-form-header__menu {
    top: 100%;
    left: 0;
    margin-top: 0.25rem;
}

.third-party-form-header__signature {
    width: 12rem;
}

.third-party-form-header__signature-box {
    height: 3.75rem;
    color: inherit;
}

.third-party-form-header__signature-box:not(:disabled):hover,
.third-party-form-header__drop {
    border-color: var(--vz-primary) !important;
    background-color: var(--vz-primary-bg-subtle) !important;
}

.third-party-form-header__signature-img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

@media (max-width: 575.98px) {
    .third-party-form-header__signature {
        width: 100%;
    }
}
</style>
