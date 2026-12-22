<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Infrastructure\Config;

use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyFormCatalogRepositoryInterface;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyDocumentCategoryDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyDocumentTypeDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormFieldDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormKind;

/**
 * Lee el catálogo de formularios de los archivos PHP del paquete
 * (`resources/forms/*.php`, uno por formulario). La lista de archivos sale de
 * `doma-third-parties.forms`: un formulario nuevo es un archivo más.
 */
final class FileThirdPartyFormCatalogRepository implements ThirdPartyFormCatalogRepositoryInterface
{
    /** @var list<ThirdPartyFormDefinition>|null */
    private ?array $forms = null;

    /** @param list<string> $paths */
    public function __construct(private readonly array $paths) {}

    public function all(): array
    {
        if ($this->forms !== null) {
            return $this->forms;
        }

        $forms = array_map(fn (string $path): ThirdPartyFormDefinition => $this->map(require $path), $this->paths);
        usort($forms, static fn (ThirdPartyFormDefinition $a, ThirdPartyFormDefinition $b): int => [$a->sortOrder, $a->code] <=> [$b->sortOrder, $b->code]);

        return $this->forms = $forms;
    }

    /** @param array<string, mixed> $form */
    private function map(array $form): ThirdPartyFormDefinition
    {
        return new ThirdPartyFormDefinition(
            code: (string) $form['code'],
            name: (string) $form['name'],
            kind: ThirdPartyFormKind::from((string) $form['kind']),
            sortOrder: (int) ($form['sort_order'] ?? 0),
            fields: array_map(static fn (array $field): ThirdPartyFormFieldDefinition => new ThirdPartyFormFieldDefinition(
                code: (string) $field['code'],
                name: (string) $field['name'],
                sectionCode: isset($field['section']) ? (string) $field['section'] : null,
                requiresApp: isset($field['requires_app']) ? (string) $field['requires_app'] : null,
                requiresData: isset($field['requires_data']) ? (string) $field['requires_data'] : null,
            ), $form['fields'] ?? []),
            documentCategories: array_map(static fn (array $category): ThirdPartyDocumentCategoryDefinition => new ThirdPartyDocumentCategoryDefinition(
                code: (string) $category['code'],
                name: (string) $category['name'],
                types: array_map(static fn (array $type): ThirdPartyDocumentTypeDefinition => new ThirdPartyDocumentTypeDefinition(
                    code: (string) $type['code'],
                    name: (string) $type['name'],
                    hasExpiration: (bool) ($type['has_expiration'] ?? false),
                ), $category['types'] ?? []),
            ), $form['document_categories'] ?? []),
            requiresApp: isset($form['requires_app']) ? (string) $form['requires_app'] : null,
            module: isset($form['module']) ? (string) $form['module'] : null,
            baseTypes: array_values(array_map(static fn (mixed $code): string => strtoupper(trim((string) $code)), (array) ($form['base_types'] ?? []))),
        );
    }
}
