<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Filtros y paginación del listado web de terceros. */
final class FilterThirdPartiesWebRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:0,1,2'],
            'search' => ['nullable', 'string'],
            'identification_type_id' => ['nullable', 'integer', 'min:1'],
            'identification_number' => ['nullable', 'string'],
            'country_id' => ['nullable', 'integer', 'min:1'],
            'region_id' => ['nullable', 'integer', 'min:1'],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'phone_number' => ['nullable', 'string'],
            'taxpayer_type_id' => ['nullable', 'integer', 'min:1'],
            'third_party_type_id' => ['nullable', 'integer', 'min:1'],
            'vat_responsibility' => ['nullable', 'in:1,2'],
            'tax_regime_type_id' => ['nullable', 'integer', 'min:1'],
            'legislation_type_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:105'],
        ];
    }
}
