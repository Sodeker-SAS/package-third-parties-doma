<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\DTOs;

/**
 * Tipo tercero de la empresa con los módulos que lo usan, los formularios que
 * pide y los campos que exige en ellos.
 */
final readonly class ThirdPartyTypeDTO
{
    /**
     * @param  list<string>  $forms
     * @param  list<string>  $requiredFields
     * @param  list<string>  $modules  códigos de los módulos que usan el tipo
     * @param  bool  $isBase  tipo base: lo crea el seeder de Suite con el mismo código en todas las empresas
     */
    public function __construct(
        public int $id,
        public string $code,
        public string $description,
        public bool $active,
        public array $forms,
        public array $requiredFields,
        public array $modules = [],
        public bool $isBase = false,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'description' => $this->description,
            'active' => $this->active,
            'forms' => $this->forms,
            'requiredFields' => $this->requiredFields,
            'modules' => $this->modules,
            'isBase' => $this->isBase,
        ];
    }
}
