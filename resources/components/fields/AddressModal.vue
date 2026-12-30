<script>
import Select2 from './Select2.vue';
import "leaflet/dist/leaflet.css";
import { LMap, LTileLayer, LMarker, LControlLayers } from "@vue-leaflet/vue-leaflet";
import { Tooltip } from 'bootstrap';

const DEFAULT_LAT = 7.064837660214018;
const DEFAULT_LNG = -73.14035251682738;
const STREET_TYPES = [
    'Avenida', 'Avenida Calle', 'Avenida Carrera', 'Calle', 'Carrera',
    'Circular', 'Circunvalar', 'Diagonal', 'Finca', 'Manzana',
    'Transversal', 'Kilómetro', 'Vereda', 'Via', 'Otro',
];

export default {
    name: 'AddressModal',
    components: { Select2, LMap, LTileLayer, LMarker, LControlLayers },
    props: {
        modelValue: { type: Boolean, default: false },
        cities: { type: Array, default: () => [] },
        loadingCities: { type: Boolean, default: false },
        initialValue: { type: Object, default: null },
        showValidationError: { type: Boolean, default: false },
        disabled: { type: Boolean, default: false },
        presetCityId: { type: [String, Number], default: null },
        required: { type: Boolean, default: false },
    },

    emits: ['update:modelValue', 'confirm', 'open', 'update:address', 'input'],

    data() {
        return {
            fullAddressInput: '',
            modalId: `address-modal-${Math.floor(Math.random() * 100000)}`,
            isHydrating: false,
            /** Tras hidratar con coords guardadas, bloquea el geocoder un momento para no pisarlas. */
            suppressAddressGeocode: false,
            form: {
                city: '',
                streetType: '',
                streetName: '',
                noNumber: false,
                numberOne: '',
                numberTwo: '',
                complement: '',
                latitude: null,
                longitude: null,
            },
            map: {
                zoom: 15,
                center: [DEFAULT_LAT, DEFAULT_LNG],
                marker: [DEFAULT_LAT, DEFAULT_LNG],
            },
            /** Respaldo al marcar "No tengo número" para restaurar al desmarcar. */
            numbersBeforeNoNumber: { numberOne: '', numberTwo: '' },
            /** 'simple' = solo texto libre; 'structured' = modal con campos y mapa. */
            addressInputMode: null,
            /** Evita que syncFullAddressInput pise el texto mientras el usuario escribe. */
            simpleInputDirty: false,
        };
    },

    created() {
        this.mapTimeout = null;
    },

    computed: {
        cityOptions() {
            return this.normalizeOptions(this.cities);
        },
        streetTypeOptions() {
            return STREET_TYPES.map((type) => ({ id: type, text: type }));
        },
        /** Texto de la ciudad seleccionada, con fallback al city_name del backend si las cities aún no cargan. */
        cityName() {
            const fromOptions = this.cityLabelForId(this.form.city);
            if (fromOptions) return fromOptions;
            const initial = this.initialValue || {};
            if (initial.city_id && String(initial.city_id) === String(this.form.city)) {
                return initial.city_name || '';
            }
            return '';
        },
        hasSimpleTextBlockingStructured() {
            return this.addressInputMode === 'simple'
                && String(this.fullAddressInput ?? '').trim() !== '';
        },
        isStructuredMode() {
            if (this.modelValue) {
                if (this.addressInputMode === 'structured') return true;
                return this.hasStructuredData({
                    city_id: this.form.city,
                    street: this.form.streetName,
                    type_of_street: this.form.streetType,
                });
            }
            return this.detectAddressInputMode(this.initialValue || {}) === 'structured';
        },
        addressInputHint() {
            if (this.isStructuredMode) return 'Dirección estructurada activa.';
            if (this.hasSimpleTextBlockingStructured) return 'Dirección en texto libre.';
            return '';
        },
    },

    watch: {
        cities() {
            this.$nextTick(() => {
                const current = this.form.city;
                if (current === '' || current === null || current === undefined) return;
                const exists = this.cityOptions.some((o) => String(o.id) === String(current));
                if (!exists) this.form.city = null;
            });
        },
        modelValue: {
            handler(isOpen) {
                if (isOpen) {
                    this.$emit('open');
                    this.hydrateForm();
                }
            },
            immediate: true,
        },
        initialValue: {
            deep: true,
            handler() {
                this.syncFullAddressInput();
            },
        },
        'form.noNumber'(isNoNumber, wasNoNumber) {
            if (this.isHydrating) return;
            if (isNoNumber) {
                this.numbersBeforeNoNumber = {
                    numberOne: String(this.form.numberOne ?? '').trim(),
                    numberTwo: String(this.form.numberTwo ?? '').trim(),
                };
                this.form.numberOne = '';
                this.form.numberTwo = '';
                return;
            }
            if (wasNoNumber === true) {
                const { numberOne, numberTwo } = this.numbersBeforeNoNumber;
                if (numberOne || numberTwo) {
                    this.form.numberOne = numberOne;
                    this.form.numberTwo = numberTwo;
                }
            }
        },
        'form.city': 'debouncedSearch',
        'form.streetType': 'debouncedSearch',
        'form.streetName': 'debouncedSearch',
        'form.numberOne': 'debouncedSearch',
        'form.numberTwo': 'debouncedSearch',
        addressInputHint() {
            this.$nextTick(() => this.initTooltips());
        },
    },

    mounted() {
        this.syncFullAddressInput();
        this.$nextTick(() => this.initTooltips());
    },
    beforeUnmount() {
        this.disposeTooltips();
    },
    methods: {
        disposeTooltips() {
            const root = this.$refs.addressModalTrigger;
            if (!root) {
                return;
            }
            root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                const tooltip = Tooltip.getInstance(el);
                if (tooltip) {
                    tooltip.dispose();
                }
            });
        },
        initTooltips() {
            this.disposeTooltips();
            const root = this.$refs.addressModalTrigger;
            if (!root) {
                return;
            }
            root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
                const existing = Tooltip.getInstance(el);
                if (existing) {
                    existing.dispose();
                }
                new Tooltip(el);
            });
        },
        hasStructuredData(source = {}) {
            const street = String(source.street ?? '').trim();
            const streetType = String(source.type_of_street ?? source.typeOfStreet ?? '').trim();
            return street !== '' || streetType !== '';
        },
        detectAddressInputMode(source = {}) {
            if (source.address_mode === 'simple') return 'simple';
            if (source.address_mode === 'structured') return 'structured';
            return this.hasStructuredData(source) ? 'structured' : 'simple';
        },
        normalizeOptions(options) {
            const list = Array.isArray(options) ? options : [];
            return list.map((option) => {
                if (option !== null && typeof option === 'object') {
                    const id = option.id ?? option.value ?? '';
                    // Las ciudades del catálogo traen el nombre en `description`.
                    const label = String(option.label ?? option.text ?? option.name ?? option.description ?? id).trim();
                    return { id, label, text: label };
                }
                return { id: option, label: String(option), text: String(option) };
            });
        },
        cityLabelForId(cityId) {
            if (cityId === null || cityId === undefined || cityId === '') return '';
            const opt = this.cityOptions.find((o) => String(o.id) === String(cityId));
            return opt ? opt.label : '';
        },
        parseCoordinate(value) {
            if (value === null || value === undefined || value === '') return null;
            const n = typeof value === 'number' ? value : parseFloat(String(value).replace(',', '.'));
            return Number.isFinite(n) ? n : null;
        },
        formatAddressNumber(n1, n2) {
            return [n1, n2].map((p) => String(p ?? '').trim()).filter(Boolean).join('-');
        },
        /** Formatea "Calle 5E #28A-56, Complemento, Ciudad" desde piezas ya extraídas. */
        joinAddressParts({ streetType, street, number, complement, city }) {
            const streetFull = [streetType, street].filter(Boolean).join(' ').trim();
            const streetWithNumber = streetFull && number
                ? `${streetFull} #${number}`
                : (streetFull || number);
            return [streetWithNumber, complement, city].filter(Boolean).join(', ');
        },
        formatAddressFromForm() {
            const number = this.form.noNumber
                ? ''
                : this.formatAddressNumber(this.form.numberOne, this.form.numberTwo);
            return this.joinAddressParts({
                streetType: this.form.streetType,
                street: this.form.streetName,
                number,
                complement: (this.form.complement || '').trim(),
                city: this.cityName,
            });
        },
        formatAddressFromBackend(initial = {}) {
            if (initial.full_address) return initial.full_address;
            const hasNumber = String(initial.has_number ?? '1') !== '0';
            const number = hasNumber
                ? this.formatAddressNumber(initial.number_1, initial.number_2)
                : '';
            return this.joinAddressParts({
                streetType: initial.type_of_street,
                street: initial.street,
                number,
                complement: String(initial.additional_information ?? '').trim(),
                city: initial.city_name || this.cityLabelForId(initial.city_id),
            });
        },
        resetStreetFields() {
            this.numbersBeforeNoNumber = { numberOne: '', numberTwo: '' };
            this.form.streetType = '';
            this.form.streetName = '';
            this.form.noNumber = false;
            this.form.numberOne = '';
            this.form.numberTwo = '';
            this.form.complement = '';
            this.form.latitude = null;
            this.form.longitude = null;
            this.map.center = [DEFAULT_LAT, DEFAULT_LNG];
            this.map.marker = [DEFAULT_LAT, DEFAULT_LNG];
        },
        resetStructuredForm() {
            this.resetStreetFields();
            this.form.city = '';
            this.recenterMap();
        },
        buildSimplePayload() {
            const raw = String(this.fullAddressInput ?? '');
            return {
                address_mode: 'simple',
                full_address: raw.trim() === '' ? null : raw,
                city_id: null,
                number_1: null,
                number_2: null,
                additional_information: null,
                type_of_street: null,
                street: null,
                has_number: '1',
                latitude: null,
                longitude: null,
            };
        },
        clearAllFields() {
            this.simpleInputDirty = false;
            this.resetStructuredForm();
            this.fullAddressInput = '';
            this.addressInputMode = 'simple';
            this.$emit('update:address', this.buildSimplePayload());
            this.$emit('input');
        },
        syncFullAddressInput() {
            if (this.simpleInputDirty) return;
            const initial = this.initialValue || {};
            this.addressInputMode = this.detectAddressInputMode(initial);
            const text = this.isStructuredMode
                ? (this.formatAddressFromBackend(initial) || '').trim()
                : (initial.full_address ?? '');
            if (text !== this.fullAddressInput) this.fullAddressInput = text;
        },
        onFullAddressInput() {
            this.addressInputMode = 'simple';
            this.simpleInputDirty = true;
            this.resetStreetFields();
            this.$emit('update:address', this.buildSimplePayload());
            this.$emit('input');
        },
        onFullAddressBlur() {
            this.simpleInputDirty = false;
            const trimmed = String(this.fullAddressInput ?? '').trim();
            if (trimmed !== this.fullAddressInput) this.fullAddressInput = trimmed;
            if (!this.isStructuredMode) this.$emit('update:address', this.buildSimplePayload());
        },
        debouncedSearch() {
            if (this.isHydrating || this.suppressAddressGeocode) return;
            clearTimeout(this.mapTimeout);
            this.mapTimeout = setTimeout(() => this.updateMapFromAddress(), 800);
        },
        async updateMapFromAddress() {
            if (!this.form.streetName || !this.form.city) return;
            const street = `${this.form.streetType} ${this.form.streetName}`.trim();
            const city = `${this.cityName}, Colombia`;
            const queries = [
                `${street} # ${this.form.numberOne}-${this.form.numberTwo}, ${city}`,
                `${street} # ${this.form.numberOne}, ${city}`,
                `${street}, ${city}`,
            ];
            for (const query of queries) {
                try {
                    const response = await fetch(
                        `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=1`,
                    );
                    const data = await response.json();
                    if (data.length) {
                        const lat = parseFloat(data[0].lat);
                        const lon = parseFloat(data[0].lon);
                        this.map.center = [lat, lon];
                        this.map.marker = [lat, lon];
                        this.form.latitude = lat;
                        this.form.longitude = lon;
                        this.recenterMap();
                        return;
                    }
                } catch (e) {
                    console.error(e);
                }
            }
        },
        /** vue-leaflet 0.10 no reacciona a :center reactivo; recentra imperativamente. */
        recenterMap() {
            this.$nextTick(() => {
                const leaflet = this.$refs.leafletMap?.leafletObject;
                if (leaflet) leaflet.setView(this.map.center, this.map.zoom);
            });
        },
        close() {
            this.$emit('update:modelValue', false);
        },
        open() {
            if (this.disabled) return;
            this.addressInputMode = 'structured';
            if (!String(this.fullAddressInput ?? '').trim()) this.resetStructuredForm();
            this.$emit('update:modelValue', true);
        },
        hydrateForm() {
            this.isHydrating = true;
            this.simpleInputDirty = false;
            clearTimeout(this.mapTimeout);

            const source = this.initialValue || {};
            const openingStructuredWithoutStreet =
                this.addressInputMode === 'structured' && !this.hasStructuredData(source);
            const initial = openingStructuredWithoutStreet ? {} : source;
            const cityId = initial.city_id || source.city_id || this.presetCityId || '';

            if (!this.isStructuredMode) {
                this.resetStreetFields();
                this.syncFullAddressInput();
                this.$nextTick(() => { this.isHydrating = false; });
                return;
            }

            const latParsed = this.parseCoordinate(initial.latitude);
            const lngParsed = this.parseCoordinate(initial.longitude);
            const lat = latParsed !== null ? latParsed : DEFAULT_LAT;
            const lng = lngParsed !== null ? lngParsed : DEFAULT_LNG;
            const noNumber = String(initial.has_number ?? '1') === '0';
            const numberOne = noNumber ? '' : String(initial.number_1 ?? '').trim();
            const numberTwo = noNumber ? '' : String(initial.number_2 ?? '').trim();
            this.numbersBeforeNoNumber = { numberOne, numberTwo };

            this.form = {
                city: cityId,
                streetType: initial.type_of_street ?? '',
                streetName: initial.street ?? '',
                noNumber,
                numberOne,
                numberTwo,
                complement: initial.additional_information ?? '',
                latitude: lat,
                longitude: lng,
            };

            this.map.center = [lat, lng];
            this.map.marker = [lat, lng];
            this.recenterMap();

            this.suppressAddressGeocode = latParsed !== null && lngParsed !== null;
            this.$nextTick(() => {
                this.isHydrating = false;
                setTimeout(() => { this.suppressAddressGeocode = false; }, 1200);
            });
        },
        onMarkerLatLngUpdate(latLng) {
            if (this.isHydrating) return;
            const lat = typeof latLng?.lat === 'number' ? latLng.lat : latLng?.[0];
            const lng = typeof latLng?.lng === 'number' ? latLng.lng : latLng?.[1];
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
            this.map.marker = [lat, lng];
            this.form.latitude = lat;
            this.form.longitude = lng;
        },
        submitAddress() {
            this.simpleInputDirty = false;
            const fullAddress = this.formatAddressFromForm() || null;
            const hasStructured = this.hasStructuredData({
                city_id: this.form.city,
                street: this.form.streetName,
                type_of_street: this.form.streetType,
            });

            if (!hasStructured && !fullAddress) {
                this.addressInputMode = 'simple';
                this.fullAddressInput = '';
                const empty = this.buildSimplePayload();
                this.$emit('confirm', empty);
                this.$emit('update:address', empty);
                this.close();
                return;
            }

            this.addressInputMode = 'structured';
            this.fullAddressInput = fullAddress || '';

            const trim = (v) => {
                const t = String(v ?? '').trim();
                return t === '' ? null : t;
            };
            const payload = {
                address_mode: 'structured',
                city_id: this.form.city || null,
                type_of_street: this.form.streetType || null,
                street: this.form.streetName || null,
                has_number: this.form.noNumber ? '0' : '1',
                number_1: this.form.noNumber ? null : trim(this.form.numberOne),
                number_2: this.form.noNumber ? null : trim(this.form.numberTwo),
                additional_information: this.form.complement || null,
                full_address: fullAddress,
                latitude: this.form.latitude ?? null,
                longitude: this.form.longitude ?? null,
            };
            this.$emit('confirm', payload);
            this.$emit('update:address', payload);
            this.close();
        },
    },
};
</script>

<template>
    <div ref="addressModalTrigger" class="address-modal-trigger">
        <label :for="`${modalId}-input`" class="form-label">Dirección <span v-if="required" class="text-danger">*</span></label>
        <div class="input-group flex-nowrap" :class="{ 'address-modal-group--error': showValidationError }">
            <div class="position-relative flex-grow-1 address-modal-input-wrap">
                <input
                    :id="`${modalId}-input`"
                    v-model="fullAddressInput"
                    type="text"
                    class="form-control"
                    :class="{
                        'form-control--validation-error': showValidationError,
                        'address-modal-input--with-icon': !!addressInputHint,
                    }"
                    maxlength="150"
                    placeholder="Ingrese dirección"
                    :disabled="disabled || isStructuredMode"
                    :aria-invalid="showValidationError"
                    @input="onFullAddressInput"
                    @blur="onFullAddressBlur"
                >
                <i
                    v-if="addressInputHint"
                    :key="addressInputHint"
                    class="ri-information-line address-modal-hint-icon"
                    data-bs-toggle="tooltip"
                    data-bs-placement="top"
                    :title="addressInputHint"
                    aria-hidden="true"
                ></i>
            </div>
            <button
                type="button"
                class="btn btn-soft-primary address-modal-trigger__btn"
                :class="{ 'address-modal-trigger__btn--disabled': disabled || hasSimpleTextBlockingStructured }"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                title="Dirección estructurada"
                :disabled="disabled || hasSimpleTextBlockingStructured"
                @click="open"
            >
                <i class="ri-map-pin-line"></i>
            </button>
        </div>
    </div>

    <div v-if="modelValue" :id="modalId" class="address-modal-overlay">
        <div class="address-modal card">
            <div class="address-modal__header">
                <div>
                    <h5 class="mb-0 fw-bold">Dirección</h5>
                    <small class="text-muted">Completa los campos y arrastra el marcador para ajustar la ubicación.</small>
                </div>
                <button type="button" class="btn-close" aria-label="Cerrar" @click="close"></button>
            </div>
            <div class="address-modal__content">
                <section>
                    <div style="height: 100%; width: 100%; min-height: 375px; z-index: 1;">
                        <l-map
                            ref="leafletMap"
                            v-model:zoom="map.zoom"
                            :center="map.center"
                            :use-global-leaflet="false"
                        >
                            <l-tile-layer
                                url="https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key=cb1_3ua0_1_61ef420d8c20917cc44061ce"
                                layer-type="base"
                                name="Calle"
                                :visible="true"
                            ></l-tile-layer>
                            <l-tile-layer
                                url="https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}"
                                layer-type="base"
                                name="Satélite"
                                :visible="false"
                            ></l-tile-layer>
                            <l-marker
                                :lat-lng="map.marker"
                                draggable
                                @update:lat-lng="onMarkerLatLngUpdate"
                            ></l-marker>
                            <l-control-layers position="topright"></l-control-layers>
                        </l-map>
                    </div>
                </section>
                <section class="address-form">
                    <div v-if="hasSimpleTextBlockingStructured" class="alert alert-info py-2 mb-3">
                        Hay una dirección en texto libre. Al guardar aquí se reemplazará por la dirección detallada.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ciudad</label>
                        <Select2
                            v-model="form.city"
                            :options="cityOptions"
                            :disabled="loadingCities || hasSimpleTextBlockingStructured"
                            value-field="id"
                            text-field="label"
                            :placeholder="loadingCities ? 'Cargando ciudades...' : 'Seleccione una ciudad...'"
                            :modal-id="modalId"
                        />
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Tipo de calle</label>
                            <Select2
                                v-model="form.streetType"
                                :options="streetTypeOptions"
                                placeholder="Seleccione..."
                                :modal-id="modalId"
                            />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ form.streetType || 'Calle' }}</label>
                            <input
                                v-model="form.streetName"
                                type="text"
                                class="form-control"
                                placeholder="5E"
                                :disabled="hasSimpleTextBlockingStructured"
                            >
                        </div>
                    </div>
                    <div class="form-check my-3">
                        <input id="no-number" v-model="form.noNumber" class="form-check-input" type="checkbox">
                        <label class="form-check-label" for="no-number">No tengo número</label>
                    </div>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label">Número</label>
                            <input
                                v-model="form.numberOne"
                                type="text"
                                class="form-control"
                                :placeholder="form.noNumber ? 'N/A' : '28A'"
                                :disabled="form.noNumber"
                            >
                        </div>
                        <div class="col-md-2 d-flex justify-content-center align-items-end">
                            <span class="text-muted mb-2" style="font-size:1rem;">-</span>
                        </div>
                        <div class="col-md-5">
                            <input
                                v-model="form.numberTwo"
                                type="text"
                                class="form-control"
                                :placeholder="form.noNumber ? 'N/A' : '56'"
                                :disabled="form.noNumber"
                            >
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Complemento</label>
                        <input
                            v-model="form.complement"
                            type="text"
                            class="form-control"
                            placeholder="Ej. Barrio, Torre 7, apto 3, etc."
                        >
                    </div>
                </section>
            </div>
            <div class="address-modal__footer">
                <button type="button" class="btn btn-light me-2" @click="clearAllFields">
                    Limpiar campos
                </button>
                <button
                    type="button"
                    class="btn btn-primary"
                    :disabled="hasSimpleTextBlockingStructured"
                    @click="submitAddress"
                >
                    Guardar
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Con error, el borde rojo abraza también el botón del mapa. */
.address-modal-group--error > .address-modal-trigger__btn {
    /* Mismo rojo que .form-control--validation-error (Select2.vue), no el del tema. */
    border-color: #dc3545 !important;
}

.address-modal-trigger__btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 44px;
}

.address-modal-trigger__btn--disabled {
    opacity: 1 !important;
    background-color: #f3f4f6;
    border-color: #d9dde7;
    color: #98a2b3;
    cursor: not-allowed;
    box-shadow: none;
}

.address-modal-trigger__btn--disabled:hover {
    background-color: #f3f4f6;
    border-color: #d9dde7;
    color: #98a2b3;
}

.address-modal-input-wrap {
    min-width: 0;
}

.address-modal-input-wrap .form-control {
    width: 100%;
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
}

.address-modal-input-wrap .form-control.address-modal-input--with-icon {
    padding-right: 2.25rem;
}

.address-modal-hint-icon {
    position: absolute;
    top: 50%;
    right: 12px;
    transform: translateY(-50%);
    font-size: 1.125rem;
    line-height: 1;
    pointer-events: auto;
    z-index: 2;
    cursor: help;
    color: var(--vz-primary, #405189);
}

.address-modal-overlay {
    position: fixed;
    inset: 0;
    background-color: rgba(14, 26, 48, 0.45);
    z-index: 1060;
    padding: 1.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

.address-modal {
    width: 100%;
    max-width: 1040px;
    border: 0;
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow: 0 20px 48px rgba(0, 0, 0, 0.2);
}

.address-modal__header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid #e7e9ef;
    gap: 1rem;
}

.address-modal__content {
    display: grid;
    grid-template-columns: minmax(320px, 1fr) minmax(320px, 1fr);
    gap: 1rem;
    padding: 1rem 1.25rem;
}

.address-form .form-label {
    margin-bottom: 0.4rem;
    font-weight: 600;
    color: #384458;
}

.address-modal__footer {
    border-top: 1px solid #e7e9ef;
    padding: 0.85rem 1.25rem;
    display: flex;
    justify-content: flex-end;
}

@media (max-width: 991px) {
    .address-modal__content {
        grid-template-columns: 1fr;
    }
}

:deep(.vue-leaflet__container) {
    height: 100% !important;
    width: 100% !important;
}
</style>