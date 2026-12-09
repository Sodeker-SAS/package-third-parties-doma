<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories\EloquentLegislationTypeRepository;

final class IndexLegislationTypesApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'], 'search' => ['sometimes', 'nullable', 'string', 'max:255'], 'id' => ['sometimes', 'nullable', 'integer', 'min:0'], 'uuid' => ['sometimes', 'nullable', 'string', 'size:26'], 'code' => ['sometimes', 'nullable', 'string', 'max:255'], 'description' => ['sometimes', 'nullable', 'string', 'max:255'], 'status' => ['sometimes', 'nullable', 'string', 'size:1', 'in:0,1'], 'sort' => ['sometimes', 'nullable', 'string', Rule::in($this->sortValues())]];
    }

    private function sortValues(): array
    {
        $v = [];
        foreach (EloquentLegislationTypeRepository::sortableColumns() as $c) {
            $v[] = $c;
            $v[] = '-'.$c;
        }

        return $v;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(['success' => false, 'message' => 'Error de validación', 'errors' => $validator->errors()->toArray()], 422));
    }
}
