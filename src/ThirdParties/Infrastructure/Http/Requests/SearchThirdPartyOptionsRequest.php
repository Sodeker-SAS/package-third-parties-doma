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
        return ['q' => ['nullable', 'string', 'max:100']];
    }

    public function term(): string
    {
        return (string) $this->validated('q', '');
    }
}
