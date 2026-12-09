<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;

/**
 * Crear o actualizar un tercero desde el formulario web (Terceros y Empresa).
 * Las reglas dependen de los tipos elegidos y de lo ya diligenciado; las
 * resuelve ResolveThirdPartyWebFormRulesService, espejo de la validación del
 * formulario. El API no pasa por aquí.
 */
final class SaveThirdPartyWebRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return app(ResolveThirdPartyWebFormRulesService::class)->execute($this->all());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'thirdPartyTypesId.*' => 'El tipo de tercero no es válido.',
            'fullName.required' => 'Debe indicar el nombre o la razón social del tercero.',
            'identificationNumber.regex' => 'El número de identificación no admite espacios ni caracteres especiales, y solo acepta letras en pasaporte y documento de identificación de extranjero.',
            'emails.required' => 'Debe asignar al menos un correo con su tipo.',
            'emails.min' => 'Debe asignar al menos un correo con su tipo.',
            'emails.*.emailTypeId.required' => 'Cada correo debe tener un tipo.',
            'emails.*.emailValue.required' => 'El correo no puede quedar vacío.',
            'emails.*.emailValue.email' => 'El correo no tiene un formato válido.',
            'address.max' => 'La dirección no puede superar 255 caracteres.',
            'addressData.full_address.max' => 'La dirección no puede superar 255 caracteres.',
            'addressData.street.max' => 'La calle de la dirección no puede superar 100 caracteres.',
            'addressData.number_1.max' => 'El número de la dirección no puede superar 10 caracteres.',
            'addressData.number_2.max' => 'El número de la dirección no puede superar 10 caracteres.',
            'addressData.additional_information.max' => 'El complemento de la dirección no puede superar 100 caracteres.',
        ];
    }
}
