<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\DTOs;

use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyDocumentCategoryDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyDocumentTypeDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormDefinition;
use Sodeker\ThirdParties\Catalog\Domain\ValueObjects\ThirdPartyFormFieldDefinition;

/** Formulario del catálogo de terceros con los campos que la empresa puede usar, como lo usa la pantalla. */
final readonly class ThirdPartyFormDTO
{
    /**
     * @param  list<array{code: string, name: string, sectionCode: ?string}>  $fields
     * @param  list<array{code: string, name: string, types: list<array{code: string, name: string, hasExpiration: bool}>}>  $documentCategories
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $kind,
        public int $sortOrder,
        public array $fields,
        public array $documentCategories,
    ) {}

    public static function fromDomain(ThirdPartyFormDefinition $form): self
    {
        return new self(
            code: $form->code,
            name: $form->name,
            kind: $form->kind->value,
            sortOrder: $form->sortOrder,
            fields: array_map(static fn (ThirdPartyFormFieldDefinition $field): array => [
                'code' => $field->code,
                'name' => $field->name,
                'sectionCode' => $field->sectionCode,
            ], $form->fields),
            documentCategories: array_map(static fn (ThirdPartyDocumentCategoryDefinition $category): array => [
                'code' => $category->code,
                'name' => $category->name,
                'types' => array_map(static fn (ThirdPartyDocumentTypeDefinition $type): array => [
                    'code' => $type->code,
                    'name' => $type->name,
                    'hasExpiration' => $type->hasExpiration,
                ], $category->types),
            ], $form->documentCategories),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'kind' => $this->kind,
            'sortOrder' => $this->sortOrder,
            'fields' => $this->fields,
            'documentCategories' => $this->documentCategories,
        ];
    }
}
