<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Rules\ThirdPartyDocumentClassificationRule;

/**
 * Adjunto del tercero: foto (`avatar`), firma (`signature`) o documento. La foto y
 * la firma son imágenes; un documento puede llevar su clasificación del catálogo
 * y su vigencia.
 */
final class SaveThirdPartyAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kind' => $this->input('kind') ?: 'document',
            'is_private' => filter_var($this->input('is_private', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function rules(): array
    {
        $maxKb = (int) config('doma-third-parties.max_upload_kb', 10240);
        $isDocument = $this->input('kind') === 'document';

        return [
            'kind' => ['required', Rule::in(['document', 'avatar', 'signature'])],
            'file' => array_values(array_filter([
                'required',
                'file',
                "max:{$maxKb}",
                $isDocument ? null : 'mimes:jpg,jpeg,png,webp',
            ])),
            'form_code' => ['nullable', 'string', 'max:40', 'required_with:category_code,type_code'],
            'category_code' => ['nullable', 'string', 'max:40', 'required_with:type_code'],
            'type_code' => ['nullable', 'string', 'max:60', 'required_with:form_code', app(ThirdPartyDocumentClassificationRule::class)],
            'description' => ['nullable', 'string', 'max:255'],
            'issued_at' => ['nullable', 'date_format:Y-m-d'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:issued_at'],
            'is_private' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'file' => 'archivo',
            'form_code' => 'formulario',
            'category_code' => 'categoría',
            'type_code' => 'tipo de documento',
            'issued_at' => 'fecha de expedición',
            'expires_at' => 'fecha de vencimiento',
        ];
    }
}
