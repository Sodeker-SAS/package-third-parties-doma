<script>
    import { SOCIAL_SECURITY } from './employeeExtension.js';

    /** Ficha de la extensión Empleado: lo que guarda `GetEmployeeExtensionContract`. */
    export default {
        name: 'EmployeeExtensionDetail',
        props: {
            /** `{ data, labels, familyMembers, status }` del backend. */
            extension: { type: Object, required: true },
        },
        computed: {
            data() {
                return this.extension.data ?? {};
            },
            labels() {
                return this.extension.labels ?? {};
            },
            sections() {
                const d = this.data;
                const l = this.labels;
                return [
                    {
                        title: 'Datos Personales',
                        fields: [
                            { label: 'Fecha Nacimiento', value: d.birthDate },
                            { label: 'Género', value: l.genderId },
                            { label: 'Tipo Sangre', value: l.bloodTypeId },
                            // Sin SAT o sin centros activos no hay centro de costos: no se muestra.
                            ...(l.costCenterCode ? [{ label: 'Centro Costos', value: l.costCenterCode }] : []),
                            { label: 'Correo Nómina', value: d.payrollEmail },
                            { label: 'Tallas', value: [d.pants && `Pantalón ${d.pants}`, d.shirts && `Camisa ${d.shirts}`, d.shoes && `Zapatos ${d.shoes}`].filter(Boolean).join(' · ') },
                        ],
                    },
                    {
                        title: 'Pago Nómina',
                        fields: [
                            { label: 'Banco', value: l.bankId },
                            { label: 'Tipo Cuenta', value: l.accountTypeId },
                            { label: 'Número Cuenta', value: d.accountNumber },
                        ],
                    },
                    {
                        title: 'Seguridad Social',
                        fields: [
                            ...SOCIAL_SECURITY.map((entity) => ({
                                label: entity.label,
                                value: [l[entity.field], d[entity.date] && `desde ${d[entity.date]}`, entity.key === 'arl' && l.levelArl].filter(Boolean).join(' · '),
                            })),
                        ],
                    },
                ];
            },
        },
    };
</script>

<template>
    <div>
        <template v-for="(section, index) in sections" :key="section.title">
            <h6 class="text-uppercase fs-11 fw-semibold text-muted" :class="index ? 'mt-4 mb-3' : 'mb-3'">{{ section.title }}</h6>
            <div class="row g-3">
                <div v-for="field in section.fields" :key="field.label" class="col-sm-6 col-lg-3">
                    <p class="text-muted fs-12 mb-1">{{ field.label }}</p>
                    <p v-if="field.value" class="fw-medium mb-0 text-break">{{ field.value }}</p>
                    <p v-else class="text-muted mb-0">Sin definir</p>
                </div>
            </div>
        </template>
        <h6 class="text-uppercase fs-11 fw-semibold text-muted mt-4 mb-3">Grupo Familiar</h6>
        <div v-if="(extension.familyMembers ?? []).length" class="list-group">
            <div v-for="member in extension.familyMembers" :key="member.uuid" class="list-group-item d-flex flex-wrap align-items-center gap-2">
                <span class="fw-medium">{{ member.fullName }}</span>
                <span class="text-muted fs-12">{{ member.kinshipLabel }} · {{ member.identification }}</span>
                <span v-if="member.isEpsBeneficiary" class="badge bg-info-subtle text-info">Beneficiario EPS</span>
                <span v-if="member.isCcfBeneficiary" class="badge bg-info-subtle text-info">Beneficiario Caja</span>
            </div>
        </div>
        <p v-else class="text-muted mb-0">Sin familiares.</p>
    </div>
</template>
