<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\ValueObjects;

/**
 * Campo de un formulario de terceros. Ningún campo es obligatorio por sí mismo:
 * lo es cuando un tipo tercero lo exige. Un campo puede no existir en una
 * empresa:
 *
 * - `requiresApp`: slug de la app que la empresa debe tener contratada (p. ej.
 *   el centro de costo sale de SAT).
 * - `requiresData`: clave de los datos que la empresa debe tener para que el
 *   campo sirva (p. ej. `activeCostCenters`: sin centros de costos activos no
 *   hay qué elegir). Lo confirma el módulo dueño del dato
 *   (`ThirdPartyFieldDataContract`).
 *
 * Un campo que no existe en la empresa no se pinta ni se exige.
 */
final readonly class ThirdPartyFormFieldDefinition
{
    public function __construct(
        public string $code,
        public string $name,
        public ?string $sectionCode,
        public ?string $requiresApp = null,
        public ?string $requiresData = null,
    ) {}

    /**
     * @param  list<string>  $contractedAppSlugs
     * @param  list<string>  $availableData  claves de los datos que la empresa tiene
     */
    public function isAvailableFor(array $contractedAppSlugs, array $availableData = []): bool
    {
        return ($this->requiresApp === null || in_array($this->requiresApp, $contractedAppSlugs, true))
            && ($this->requiresData === null || in_array($this->requiresData, $availableData, true));
    }
}
