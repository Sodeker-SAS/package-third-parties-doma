<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Application\DTOs;

/** Formularios y campos obligatorios de un tercero según sus tipos. */
final readonly class ResolvedThirdPartyFormsDTO
{
    /**
     * @param  list<ThirdPartyFormDTO>  $forms
     * @param  list<string>  $requiredFields
     */
    public function __construct(
        public array $forms,
        public array $requiredFields,
    ) {}

    public function hasForm(string $code): bool
    {
        foreach ($this->forms as $form) {
            if ($form->code === $code) {
                return true;
            }
        }

        return false;
    }

    public function requires(string $field): bool
    {
        return in_array($field, $this->requiredFields, true);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'forms' => array_map(static fn (ThirdPartyFormDTO $form): array => $form->toArray(), $this->forms),
            'requiredFields' => $this->requiredFields,
        ];
    }
}
