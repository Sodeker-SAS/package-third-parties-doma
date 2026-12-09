<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;

/**
 * Tercero con su extensión Empleado desde el módulo de una app. Las reglas del
 * tercero son las del formulario web (catálogo de formularios y tipos); los
 * obligatorios de la extensión los valida su caso de uso con el catálogo.
 */
final class SaveEmployeeThirdPartyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return app(ResolveThirdPartyWebFormRulesService::class)->execute($this->all()) + [
            'extensions' => ['nullable', 'array'],
            'extensions.employees' => ['nullable', 'array'],
            'extensions.employees.payrollEmail' => ['nullable', 'email', 'max:150'],
            'extensions.employees.familyMembers' => ['nullable', 'array'],
            'extensions.employees.familyMembers.*.identification' => ['required', 'string', 'max:20'],
            'extensions.employees.familyMembers.*.fullName' => ['required', 'string', 'max:150'],
            'extensions.employees.familyMembers.*.kinship' => ['required', 'string', 'max:30'],
        ];
    }
}
