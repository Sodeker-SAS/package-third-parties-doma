<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\Services;

use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormKind;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyTypeForms;

/**
 * Qué formularios y campos le sirven a una empresa y qué exige un tercero según
 * sus tipos.
 *
 * Un formulario del catálogo le sirve a una empresa salvo que dependa de una app
 * que no tiene contratada (Colaborador, de Iris, mientras guarde en `irs_*`); se
 * usa cuando un tipo lo pide. De cada formulario desaparecen los campos que
 * dependen de una app que la empresa no tiene o de datos que no tiene (p. ej. el
 * centro de costo: sin SAT o sin centros activos). Ningún campo es obligatorio
 * por sí mismo: lo es si un tipo lo exige.
 */
final class ApplicableThirdPartyFormsResolver
{
    /**
     * @param  list<ThirdPartyFormDefinition>  $forms
     * @param  list<string>  $contractedAppSlugs
     * @param  list<string>  $availableData  claves de datos que la empresa tiene (p. ej. `activeCostCenters`)
     * @return array<string, ThirdPartyFormDefinition> por código, en orden, con solo los campos disponibles
     */
    public function applicable(array $forms, array $contractedAppSlugs, array $availableData = []): array
    {
        $applicable = [];

        foreach ($forms as $form) {
            if (! $form->isAvailableFor($contractedAppSlugs)) {
                continue;
            }
            $applicable[$form->code] = $form->onlyAvailableFields($contractedAppSlugs, $availableData);
        }

        return $applicable;
    }

    /**
     * Formularios de un tercero: los `core` y los que piden sus tipos.
     *
     * @param  array<string, ThirdPartyFormDefinition>  $applicable
     * @param  list<ThirdPartyTypeForms>  $types  los tipos del tercero
     * @return array<string, ThirdPartyFormDefinition>
     */
    public function formsOf(array $applicable, array $types): array
    {
        $codes = [];
        foreach ($types as $type) {
            array_push($codes, ...$type->formCodes());
        }

        return array_filter(
            $applicable,
            static fn (ThirdPartyFormDefinition $form): bool => $form->kind === ThirdPartyFormKind::Core || in_array($form->code, $codes, true),
        );
    }

    /**
     * Campos obligatorios de un tercero: los que exige cada uno de sus tipos en
     * los formularios que le aplican (unión), si el campo está disponible.
     *
     * @param  array<string, ThirdPartyFormDefinition>  $forms  los del tercero (formsOf)
     * @param  list<ThirdPartyTypeForms>  $types
     * @return list<string>
     */
    public function requiredFields(array $forms, array $types): array
    {
        $required = [];

        foreach ($types as $type) {
            foreach ($type->requiredFieldsByForm as $formCode => $fields) {
                $form = $forms[$formCode] ?? null;
                if ($form === null) {
                    continue;
                }
                array_push($required, ...array_filter($fields, static fn (string $field): bool => $form->hasField($field)));
            }
        }

        $required = array_values(array_unique($required));
        sort($required, SORT_STRING);

        return $required;
    }
}
