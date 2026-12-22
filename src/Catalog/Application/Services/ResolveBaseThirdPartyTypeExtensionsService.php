<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\Services;

use Sodeker\ThirdParties\Catalog\Contracts\BaseThirdPartyType;
use Sodeker\ThirdParties\Catalog\Contracts\ResolveBaseThirdPartyTypeExtensionsContract;
use Sodeker\ThirdParties\Catalog\Domain\Exceptions\InvalidThirdPartyFormCatalogException;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\ThirdPartyFormCatalogRepositoryInterface;

final class ResolveBaseThirdPartyTypeExtensionsService implements ResolveBaseThirdPartyTypeExtensionsContract
{
    public function __construct(private ThirdPartyFormCatalogRepositoryInterface $forms) {}

    public function all(): array
    {
        $extensions = [];
        foreach (BaseThirdPartyType::cases() as $type) {
            if (($extension = $type->extension()) !== null) {
                $extensions[$type->value] = $extension;
            }
        }

        foreach ($this->forms->all() as $form) {
            if ($form->baseTypes === []) {
                continue;
            }
            if ($form->module === null || trim($form->module) === '') {
                throw InvalidThirdPartyFormCatalogException::withoutModule($form->code);
            }
            foreach ($form->baseTypes as $code) {
                if (BaseThirdPartyType::fromCode($code) === null) {
                    throw InvalidThirdPartyFormCatalogException::notABaseType($form->code, $code);
                }
                $taken = $extensions[$code] ?? null;
                if ($taken !== null && $taken !== ['module' => $form->module, 'form' => $form->code]) {
                    throw InvalidThirdPartyFormCatalogException::typeTaken($code, $form->code, $taken['form']);
                }
                $extensions[$code] = ['module' => $form->module, 'form' => $form->code];
            }
        }

        return $extensions;
    }

    public function forCode(string $code): ?array
    {
        return $this->all()[strtoupper(trim($code))] ?? null;
    }
}
