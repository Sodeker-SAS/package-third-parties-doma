<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartyDocumentClassificationService;

/**
 * La clasificación de un documento (formulario, categoría y tipo) existe en el
 * catálogo de un formulario que aplica a la empresa. Se valida sobre `type_code`.
 */
final class ThirdPartyDocumentClassificationRule implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(private readonly ValidateThirdPartyDocumentClassificationService $classification) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $formCode = isset($this->data['form_code']) ? (string) $this->data['form_code'] : null;
        $categoryCode = isset($this->data['category_code']) ? (string) $this->data['category_code'] : null;

        if (! $this->classification->isValid($formCode, $categoryCode, (string) $value)) {
            $fail('El tipo de documento no existe en el catálogo de los formularios de la empresa.');
        }
    }
}
