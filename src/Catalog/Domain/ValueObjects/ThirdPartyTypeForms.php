<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Domain\ValueObjects;

/**
 * Tipo tercero de la empresa con los módulos que lo usan, los formularios que
 * pide y, por formulario, los campos que exige. Es lo guardado; lo que aplica lo
 * decide el resolvedor.
 */
final readonly class ThirdPartyTypeForms
{
    /**
     * @param  array<string, list<string>>  $requiredFieldsByForm  código de formulario => campos que exige
     * @param  list<string>  $moduleCodes  módulos (extensiones de terceros) que usan el tipo
     * @param  bool  $isBase  tipo base (`BaseThirdPartyType`): existe en todas las empresas y no se borra
     */
    public function __construct(
        public int $id,
        public string $code,
        public string $description,
        public bool $active,
        public array $requiredFieldsByForm,
        public array $moduleCodes = [],
        public bool $isBase = false,
    ) {}

    /** @return list<string> */
    public function formCodes(): array
    {
        return array_keys($this->requiredFieldsByForm);
    }

    public function isUsedBy(string $moduleCode): bool
    {
        return in_array($moduleCode, $this->moduleCodes, true);
    }
}
