<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Actualización de terceros existentes por lotes desde la API por códigos de
 * catálogo (POST third-parties/update).
 *
 * Solo valida la forma del envío: una lista de terceros (cada uno con su `ref`
 * opcional y único) y el actor. Los datos de cada tercero los valida
 * UpdateThirdPartiesFromCatalogHandler con el mismo método de
 * POST third-parties/update/validate.
 */
final class UpdateThirdPartiesFromCatalogApiRequest extends FormRequest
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
            'third_parties' => ['required', 'array', 'list', 'min:1', 'max:'.self::maxItems()],
            'third_parties.*.ref' => ['nullable', 'distinct'],
            'updated_by' => ['nullable', 'string', 'size:26'],
        ];
    }

    public function messages(): array
    {
        return [
            'third_parties.required' => 'Debe enviar al menos un tercero en third_parties.',
            'third_parties.array' => 'third_parties debe ser una lista de terceros.',
            'third_parties.list' => 'third_parties debe ser una lista de terceros.',
            'third_parties.min' => 'Debe enviar al menos un tercero en third_parties.',
            'third_parties.max' => 'No se pueden actualizar más de '.self::maxItems().' terceros por petición.',
            'third_parties.*.ref.distinct' => 'El ref :input está repetido en el lote.',
        ];
    }

    public static function maxItems(): int
    {
        return max(1, (int) config('doma-third-parties.batch.update_max', 100));
    }
}
