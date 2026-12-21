<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Texto que el usuario escribe en un autocompletar de terceros (`?q=`). */
final class SearchThirdPartyOptionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['q' => mb_substr(trim((string) $this->query('q', '')), 0, 100)]);
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            // Códigos de tipo tercero que pide el campo (`?types[]=EPS`).
            'types' => ['nullable', 'array', 'max:20'],
            'types.*' => ['string', 'max:30'],
        ];
    }

    public function term(): string
    {
        return (string) $this->validated('q', '');
    }

    /**
     * Códigos de tipo que pidió el campo, en mayúscula; `null` si no pidió ninguno.
     *
     * @return list<string>|null
     */
    public function typeCodes(): ?array
    {
        if (! $this->has('types')) {
            return null;
        }

        return self::normalizeCodes((array) $this->validated('types', []));
    }

    /**
     * Códigos que la app fijó en la ruta con `->defaults('third_party_types', [...])`:
     * el campo no puede buscar fuera de ellos. `null` si la ruta no limita tipos.
     *
     * @return list<string>|null
     */
    public function allowedTypeCodes(): ?array
    {
        $allowed = $this->route()?->parameter('third_party_types');

        return is_array($allowed) ? self::normalizeCodes($allowed) : null;
    }

    /**
     * @param  array<mixed>  $codes
     * @return list<string>
     */
    private static function normalizeCodes(array $codes): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $code): string => strtoupper(trim((string) $code)), $codes),
            static fn (string $code): bool => $code !== '',
        )));
    }
}
