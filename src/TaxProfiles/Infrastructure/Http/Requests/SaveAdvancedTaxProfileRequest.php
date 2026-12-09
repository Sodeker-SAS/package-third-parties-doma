<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ResolveThirdPartyWebFormRulesService;

/**
 * Configuración Avanzada del perfil tributario (contabilidad): declarante,
 * residencia fiscal, opción art. 383, condiciones especiales y perfiles
 * municipales. Nunca es obligatoria.
 */
final class SaveAdvancedTaxProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $triState = 'in:yes,no,undetermined';

        return [
            'taxpayerTypeId' => ['nullable', 'integer'],
            'vatResponsibility' => ['nullable', 'string'],
            'legislationTypeId' => ['nullable', 'integer'],
            'taxProfile.incomeTaxFiler' => ['nullable', $triState],
            'taxProfile.taxResidencyStatus' => ['nullable', 'in:resident,non_resident,undetermined'],
            'taxProfile.taxResidenceCountryId' => ['nullable', 'integer', 'required_if:taxProfile.taxResidencyStatus,non_resident'],
            'taxProfile.article383Option' => ['nullable', $triState],
            'taxProfile.qualifications' => ['nullable', 'array'],
            'taxProfile.qualifications.*.uuid' => ['nullable', 'string', 'size:26'],
            'taxProfile.qualifications.*.qualificationCode' => ['required', 'string', 'max:40'],
            'taxProfile.qualifications.*.legalBasis' => ['nullable', 'string', 'max:255'],
            'taxProfile.qualifications.*.validFrom' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.qualifications.*.validTo' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.qualifications.*.observations' => ['nullable', 'string', 'max:500'],
            'taxProfile.municipalProfiles' => ['nullable', 'array'],
            'taxProfile.municipalProfiles.*.uuid' => ['nullable', 'string', 'size:26'],
            'taxProfile.municipalProfiles.*.cityId' => ['required', 'integer', 'min:1'],
            'taxProfile.municipalProfiles.*.isIcaTaxpayer' => ['nullable', $triState],
            'taxProfile.municipalProfiles.*.isIcaWithholdingAgent' => ['nullable', $triState],
            'taxProfile.municipalProfiles.*.isIcaSelfWithholder' => ['nullable', $triState],
            'taxProfile.municipalProfiles.*.registrationNumber' => ['nullable', 'string', 'max:40'],
            'taxProfile.municipalProfiles.*.regimeCode' => ['nullable', 'in:ordinary,simplified,simple'],
            'taxProfile.municipalProfiles.*.validFrom' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.municipalProfiles.*.validTo' => ['nullable', 'date_format:Y-m-d'],
            'taxProfile.municipalProfiles.*.activities' => ['nullable', 'array'],
            'taxProfile.municipalProfiles.*.activities.*.activityCode' => ['nullable', 'string', 'max:20'],
            'taxProfile.municipalProfiles.*.activities.*.description' => ['nullable', 'string', 'max:255'],
            'taxProfile.municipalProfiles.*.activities.*.isMain' => ['nullable', 'boolean'],
        ] + ResolveThirdPartyWebFormRulesService::taxProfileRules();
    }
}
