/**
 * Registro de la extensión Empleado (`employees`) en el formulario y la ficha
 * del tercero. Se carga con el paquete: una app no registra nada.
 */
import { registerThirdPartyExtension } from '../../utils/thirdPartyExtensions.js';
import EmployeeExtension from './EmployeeExtension.vue';
import EmployeeExtensionDetail from './EmployeeExtensionDetail.vue';
import { EMPLOYEES_FORM, EMPLOYEE_SECTIONS, createEmployeeState, validateEmployeeState, employeePayload } from './employeeExtension.js';

registerThirdPartyExtension(EMPLOYEES_FORM, {
    sections: EMPLOYEE_SECTIONS,
    component: EmployeeExtension,
    detailComponent: EmployeeExtensionDetail,
    createState: createEmployeeState,
    validate: validateEmployeeState,
    payload: employeePayload,
});

export { EMPLOYEES_FORM, createEmployeeState, validateEmployeeState, employeePayload };
