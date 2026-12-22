<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\ValueObjects;

/**
 * Formulario del catálogo de terceros, definido en el paquete. No pertenece a un
 * módulo: aplica a un tercero cuando alguno de sus tipos lo pide (`core` aplica
 * siempre). En la base solo se guardan su código y los de sus campos.
 *
 * `requiresApp`: app que la empresa debe tener contratada para usarlo, cuando
 * sus datos viven en tablas de esa app (Colaborador guarda en `irs_*` mientras
 * no tenga tablas propias del tercero).
 */
final readonly class ThirdPartyFormDefinition
{
    /**
     * @param  list<ThirdPartyFormFieldDefinition>  $fields
     * @param  list<ThirdPartyDocumentCategoryDefinition>  $documentCategories
     * @param  ?string  $module  módulo extensión que guarda el formulario (código del catálogo de permisos)
     * @param  list<string>  $baseTypes  tipos base que nacen ligados a ese módulo y a este formulario
     */
    public function __construct(
        public string $code,
        public string $name,
        public ThirdPartyFormKind $kind,
        public int $sortOrder,
        public array $fields,
        public array $documentCategories,
        public ?string $requiresApp = null,
        public ?string $module = null,
        public array $baseTypes = [],
    ) {}

    /** @param list<string> $contractedAppSlugs */
    public function isAvailableFor(array $contractedAppSlugs): bool
    {
        return $this->requiresApp === null || in_array($this->requiresApp, $contractedAppSlugs, true);
    }

    public function hasField(string $code): bool
    {
        foreach ($this->fields as $field) {
            if ($field->code === $code) {
                return true;
            }
        }

        return false;
    }

    /**
     * Claves de datos que piden sus campos; con apps, solo las de los campos de
     * esas apps.
     *
     * @param  list<string>|null  $contractedAppSlugs
     * @return list<string>
     */
    public function requiredDataKeys(?array $contractedAppSlugs = null): array
    {
        $keys = [];
        foreach ($this->fields as $field) {
            if ($field->requiresData === null) {
                continue;
            }
            if ($contractedAppSlugs !== null && $field->requiresApp !== null && ! in_array($field->requiresApp, $contractedAppSlugs, true)) {
                continue;
            }
            $keys[] = $field->requiresData;
        }

        return array_values(array_unique($keys));
    }

    /**
     * El mismo formulario sin los campos que la empresa no puede usar: los de una
     * app que no tiene contratada o los que piden datos que no tiene.
     *
     * @param  list<string>  $contractedAppSlugs
     * @param  list<string>  $availableData
     */
    public function onlyAvailableFields(array $contractedAppSlugs, array $availableData = []): self
    {
        return new self(
            code: $this->code,
            name: $this->name,
            kind: $this->kind,
            sortOrder: $this->sortOrder,
            fields: array_values(array_filter(
                $this->fields,
                static fn (ThirdPartyFormFieldDefinition $field): bool => $field->isAvailableFor($contractedAppSlugs, $availableData),
            )),
            documentCategories: $this->documentCategories,
            requiresApp: $this->requiresApp,
        );
    }
}
