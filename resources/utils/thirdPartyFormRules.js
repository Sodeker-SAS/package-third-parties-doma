/**
 * Reglas de las responsabilidades del RUT en el formulario de terceros.
 *
 * Las compatibilidades son datos del catálogo (`shd_tax_regime_type_incompatibilities`,
 * DOMA-183): pares de responsabilidades que no pueden estar vigentes a la vez. El
 * backend valida lo mismo con las vigencias; aquí solo se evita elegir una
 * combinación imposible.
 */

/** Ids incompatibles con alguno de los elegidos, según los pares del catálogo. */
export function incompatibleTaxRegimeTypeIds(selectedIds, incompatibilities = []) {
    const selected = new Set((selectedIds ?? []).map(Number));
    const blocked = new Set();
    incompatibilities.forEach(([left, right]) => {
        if (selected.has(Number(left))) blocked.add(Number(right));
        if (selected.has(Number(right))) blocked.add(Number(left));
    });
    selected.forEach((id) => blocked.delete(id));
    return [...blocked];
}

/** Primer par incompatible entre los elegidos, o null. */
export function findIncompatiblePair(selectedIds, incompatibilities = []) {
    const selected = new Set((selectedIds ?? []).map(Number));
    return incompatibilities.find(([left, right]) => selected.has(Number(left)) && selected.has(Number(right))) ?? null;
}
