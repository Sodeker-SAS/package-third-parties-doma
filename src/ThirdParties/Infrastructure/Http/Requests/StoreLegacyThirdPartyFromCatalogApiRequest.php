<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * @deprecated Contrato anterior de POST third-parties/create (un solo tercero).
 * Se conserva sin cambios mientras sus consumidores migran a POST third-parties/store.
 */
final class StoreLegacyThirdPartyFromCatalogApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $validator->errors()->all(),
            ], 422)
        );
    }

    public function rules(): array
    {
        return [
            'third_party' => ['required', 'array'],
            'third_party.identification_number' => ['required', 'string', 'max:20'],
            'third_party.identification_type' => ['nullable', 'string'],
            'third_party.third_party_types' => ['nullable', 'array'],
            'third_party.dv' => ['nullable', 'string'],
            'third_party.issuance_city' => ['nullable', 'string'],
            'third_party.country' => ['nullable', 'string'],
            'third_party.city' => ['nullable', 'string'],
            'third_party.city_id' => ['nullable', 'string'],
            'third_party.region' => ['nullable', 'string'],
            'third_party.region_id' => ['nullable', 'string'],
            'third_party.legislation_type' => ['nullable', 'string'],
            'third_party.tax_regime_types' => ['nullable', 'array'],
            'third_party.tax_regime_types.*' => ['string'],
            // PN o PJ. Si no llega o no es ninguno de los dos, la persona queda sin determinar
            // y la respuesta lo avisa (AdaptLegacyThirdPartyPayloadService).
            'third_party.taxpayer_type' => ['nullable', 'string'],
            'third_party.vat_responsibility' => ['nullable', 'string'],
            'third_party.first_name' => ['nullable', 'string', 'max:255'],
            'third_party.other_names' => ['nullable', 'string', 'max:255'],
            'third_party.first_last_name' => ['nullable', 'string', 'max:255'],
            'third_party.second_last_name' => ['nullable', 'string', 'max:255'],
            'third_party.company_name' => ['nullable', 'string', 'max:255'],
            'third_party.address' => ['nullable', 'string', 'max:255'],
            'third_party.phone_code' => ['nullable', 'string', 'max:10'],
            'third_party.phone_number' => ['nullable', 'string', 'max:20'],
            'third_party.emails' => ['nullable', 'array'],
            'third_party.emails.*.email_type' => ['required_with:third_party.emails', 'string'],
            'third_party.emails.*.email' => ['required_with:third_party.emails', 'email', 'max:254'],
            'third_party.contact_phone_code' => ['nullable', 'string', 'max:10'],
            'third_party.contact_phone_number' => ['nullable', 'string', 'max:20'],
            'created_by' => ['nullable', 'string', 'size:26'],
        ];
    }
}
