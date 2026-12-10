/**
 * Marca «!» de una pestaña o sección del formulario: roja si la validación
 * rechazó algún campo (`errors`: falta un obligatorio, el DV no corresponde, un
 * correo con formato inválido…) y amarilla si hay campos pendientes que aún no
 * se han validado (`pending`). Sin ninguno, no hay marca.
 */
export function fieldMark(item) {
    if (Number(item?.errors) > 0) return { tone: 'danger', title: 'Hay campos con error' };
    if (Number(item?.pending) > 0) return { tone: 'warning', title: 'Hay campos pendientes' };
    return null;
}
