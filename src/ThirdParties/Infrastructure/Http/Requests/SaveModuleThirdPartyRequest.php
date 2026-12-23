<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;

/**
 * Tercero de un módulo extensión (`ModuleThirdPartyController`): las reglas del tercero según sus
 * tipos. El bloque `extensions.<formulario>` lo valida el guardador de la extensión, que recibe
 * los obligatorios del tercero (`ThirdPartyExtensionSaverContract`).
 */
final class SaveModuleThirdPartyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return app(ResolveThirdPartyWebFormRulesService::class)->execute($this->all()) + [
            'extensions' => ['nullable', 'array'],
        ];
    }
}
