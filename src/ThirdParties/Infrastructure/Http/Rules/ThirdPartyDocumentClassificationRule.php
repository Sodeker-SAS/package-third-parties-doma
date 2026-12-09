<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;

/**
 * La clasificación de un documento (formulario, categoría y tipo) existe en el
 * catálogo de un formulario que aplica a la empresa. Se valida sobre `type_code`.
 */
final class ThirdPartyDocumentClassificationRule implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private ListApplicableThirdPartyFormsContract $forms) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $formCode = (string) ($this->data['form_code'] ?? '');
        $categoryCode = (string) ($this->data['category_code'] ?? '');

        $form = current(array_filter($this->forms->execute(), static fn (ThirdPartyFormDTO $item): bool => $item->code === $formCode)) ?: null;
        $category = $form ? current(array_filter($form->documentCategories, static fn (array $item): bool => $item['code'] === $categoryCode)) : null;
        $type = $category ? current(array_filter($category['types'], static fn (array $item): bool => $item['code'] === (string) $value)) : null;

        if (! $type) {
            $fail('El tipo de documento no existe en el catálogo de los formularios de la empresa.');
        }
    }
}
