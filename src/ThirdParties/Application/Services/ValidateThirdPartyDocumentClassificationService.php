<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\Catalog\Application\DTOs\ThirdPartyFormDTO;
use Sodeker\ThirdParties\Catalog\Contracts\ListApplicableThirdPartyFormsContract;

/**
 * La clasificación de un documento (formulario → categoría → tipo) existe en el
 * catálogo de los formularios que aplican a la empresa. Única fuente de la regla:
 * la usan la validación HTTP y el guardado, que también llaman otros módulos.
 */
final class ValidateThirdPartyDocumentClassificationService
{
    public function __construct(private readonly ListApplicableThirdPartyFormsContract $forms) {}

    public function isValid(?string $formCode, ?string $categoryCode, ?string $typeCode): bool
    {
        $form = current(array_filter(
            $this->forms->execute(),
            static fn (ThirdPartyFormDTO $item): bool => $item->code === (string) $formCode,
        )) ?: null;
        $category = $form ? current(array_filter(
            $form->documentCategories,
            static fn (array $item): bool => $item['code'] === (string) $categoryCode,
        )) : null;
        $type = $category ? current(array_filter(
            $category['types'],
            static fn (array $item): bool => $item['code'] === (string) $typeCode,
        )) : null;

        return (bool) $type;
    }
}
