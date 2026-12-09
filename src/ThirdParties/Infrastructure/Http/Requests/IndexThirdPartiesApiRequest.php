<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class IndexThirdPartiesApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normaliza el filtro por tipo(s) de tercero: acepta un valor único
     * (`?third_party_type_id=3`) o un arreglo (`?third_party_type_id[]=3&...`) y
     * lo deja siempre como arreglo para el resto del flujo.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('third_party_type_id')) {
            return;
        }

        $value = $this->input('third_party_type_id');

        if ($value === null || $value === '') {
            $this->merge(['third_party_type_id' => []]);

            return;
        }

        if (! is_array($value)) {
            $this->merge(['third_party_type_id' => [$value]]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', 'string', 'size:1', 'in:0,1'],
            'include_change_history' => ['sometimes', 'boolean'],
            'third_party_type_id' => ['sometimes', 'array'],
            'third_party_type_id.*' => ['integer', 'min:1'],
        ];
    }
}
