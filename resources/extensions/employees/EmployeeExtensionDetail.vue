<script>
    import DetailFields from '../../components/sections/DetailFields.vue';
    import '../../components/grid.css';
    import { formatDisplayDate as formatDate } from '../../utils/thirdPartyDisplay.js';
    import { SOCIAL_SECURITY } from './employeeExtension.js';

    /**
     * Ficha de la extensión Empleado: lo que guarda `GetEmployeeExtensionContract`,
     * con la misma disposición que el formulario. Con `section` pinta solo esa
     * sección (Datos Personales, Entidades o Familiares), como la ficha del tercero;
     * sin ella, todas seguidas.
     */
    export default {
        name: 'EmployeeExtensionDetail',
        components: { DetailFields },
        props: {
            /** `{ data, labels, familyMembers, status }` del backend. */
            extension: { type: Object, required: true },
            /** `personal`, `entities` o `family`; null, todas. */
            section: { type: String, default: null },
        },
        computed: {
            data() {
                return this.extension.data ?? {};
            },
            labels() {
                return this.extension.labels ?? {};
            },
            familyMembers() {
                return this.extension.familyMembers ?? [];
            },
            personalFields() {
                const d = this.data;
                const l = this.labels;
                return [
                    { label: 'Fecha nacimiento', value: formatDate(d.birthDate) },
                    { label: 'Género', value: l.genderId },
                    { label: 'Tipo sangre', value: l.bloodTypeId },
                    // Sin SAT o sin centros activos no hay centro de costos: no se muestra.
                    ...(l.costCenterCode ? [{ label: 'Centro costos', value: l.costCenterCode }] : []),
                    { label: 'Correo nómina', value: d.payrollEmail },
                ];
            },
            sizeFields() {
                const d = this.data;
                return [
                    { label: 'Pantalón', value: d.pants },
                    { label: 'Camisa', value: d.shirts },
                    { label: 'Zapatos', value: d.shoes },
                    { label: 'Fecha tallas', value: formatDate(d.sizesDate) },
                ];
            },
            bankFields() {
                const d = this.data;
                const l = this.labels;
                return [
                    { label: 'Banco', value: l.bankId, col: 'col-md-6' },
                    { label: 'Tipo cuenta', value: l.accountTypeId, col: 'col-sm-6 col-md-3' },
                    { label: 'Número cuenta', value: d.accountNumber, col: 'col-sm-6 col-md-3' },
                ];
            },
            arlFields() {
                const arl = SOCIAL_SECURITY.find((entity) => entity.key === 'arl');
                return [
                    { label: 'ARL', value: this.labels[arl.field], col: 'col-md-6' },
                    { label: 'Fecha afiliación', value: formatDate(this.data[arl.date]), col: 'col-sm-6 col-md-3' },
                    { label: 'Nivel riesgo', value: this.labels.levelArl, col: 'col-sm-6 col-md-3' },
                ];
            },
            /** Las demás entidades, en la grilla como en el formulario. */
            entityRows() {
                return SOCIAL_SECURITY.filter((entity) => entity.key !== 'arl').map((entity) => ({
                    ...entity,
                    name: this.labels[entity.field] ?? '',
                    date: formatDate(this.data[entity.date]),
                }));
            },
        },
        methods: {
            formatDate,
            shows(key) {
                return this.section === null || this.section === key;
            },
        },
    };
</script>

<template>
    <div class="employee-detail" :class="{ 'employee-detail--fill': section === 'family' || section === 'entities' }">
        <template v-if="shows('personal')">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Datos Personales</h6>
            <DetailFields :fields="personalFields" class="mb-4" />
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Tallas Dotación</h6>
            <DetailFields :fields="sizeFields" col="col-sm-6 col-md-3" :class="{ 'mb-4': section === null }" />
        </template>

        <template v-if="shows('entities')">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Pago Nómina</h6>
            <DetailFields :fields="bankFields" class="mb-4" />
            <h6 class="text-uppercase fs-11 fw-semibold text-muted mb-3">Seguridad Social</h6>
            <DetailFields :fields="arlFields" class="mb-3" />
            <div class="tp-grid employee-detail__grid" :class="section === 'entities' ? 'tp-grid--flush tp-grid--flush-bottom' : 'mb-4'">
                <table class="tp-grid__table">
                    <colgroup>
                        <col :style="{ width: '30%' }">
                        <col>
                        <col :style="{ width: '28%' }">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Subsistema</th>
                            <th>Entidad</th>
                            <th>Fecha afiliación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="entity in entityRows" :key="entity.key">
                            <td>
                                <p class="fw-medium mb-0">{{ entity.label }}</p>
                                <p class="text-muted fs-12 mb-0">{{ entity.description }}</p>
                            </td>
                            <td :class="{ 'text-muted': !entity.name }">{{ entity.name || 'Sin definir' }}</td>
                            <td :class="{ 'text-muted': !entity.date }">{{ entity.date || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <template v-if="shows('family')">
            <h6 v-if="section === null" class="text-uppercase fs-11 fw-semibold text-muted mb-3">Grupo Familiar</h6>
            <div class="tp-grid employee-detail__grid" :class="{ 'tp-grid--flush tp-grid--flush-top tp-grid--flush-bottom': section === 'family' }">
                <table v-if="familyMembers.length" class="tp-grid__table">
                    <colgroup>
                        <col :style="{ width: section === 'family' ? 'calc(var(--tp-grid-gutter) + 32px)' : '48px' }">
                        <col>
                        <col :style="{ width: '20%' }">
                        <col :style="{ width: '18%' }">
                        <col :style="{ width: '22%' }">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="text-center">#</th>
                            <th>Familiar</th>
                            <th>Parentesco</th>
                            <th>Teléfono</th>
                            <th>Beneficiario</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(member, index) in familyMembers" :key="member.uuid ?? index">
                            <td class="tp-grid__index">{{ index + 1 }}</td>
                            <td>
                                <p class="fw-medium mb-0 text-break">{{ member.fullName }}</p>
                                <p class="text-muted fs-12 mb-0">{{ member.identification }}<template v-if="member.birthDate"> · {{ formatDate(member.birthDate) }}</template></p>
                            </td>
                            <td>{{ member.kinshipLabel || '—' }}</td>
                            <td :class="{ 'text-muted': !member.phone }">{{ member.phone || '—' }}</td>
                            <td>
                                <span v-if="member.isEpsBeneficiary" class="badge bg-info-subtle text-info me-1">EPS</span>
                                <span v-if="member.isCcfBeneficiary" class="badge bg-info-subtle text-info">Caja</span>
                                <span v-if="!member.isEpsBeneficiary && !member.isCcfBeneficiary" class="text-muted">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div v-else class="employee-detail__empty">
                    <i class="ri-group-line" aria-hidden="true"></i>
                    <p class="mb-0">Sin familiares registrados.</p>
                </div>
            </div>
        </template>
    </div>
</template>

<style scoped>
/* Entidades y Familiares: la grilla llega al pie de la tarjeta; el vacío queda centrado. */
.employee-detail--fill,
.employee-detail--fill .employee-detail__grid {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}

.employee-detail__empty {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem 1rem;
    font-size: 0.8125rem;
    color: var(--vz-secondary-color);
}

.employee-detail__empty > i {
    font-size: 1.75rem;
    line-height: 1;
    margin-bottom: 0.5rem;
}

@media (max-width: 767.98px) {
    .employee-detail__grid {
        overflow-x: auto;
    }

    .employee-detail__grid .tp-grid__table {
        min-width: 36rem;
    }
}
</style>
