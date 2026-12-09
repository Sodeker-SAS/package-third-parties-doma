<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/**
 * Condiciones especiales del tercero que cambian la tributación (calidades con
 * soporte legal y habilitaciones sectoriales). Las define contabilidad.
 * PENDIENTE DE APROBACIÓN CONTABLE: la lista de condiciones.
 */
enum TaxQualification: string
{
    case NonTaxpayer = 'non_taxpayer';
    case Exempt = 'exempt';
    case NotSubjectWithholding = 'not_subject_withholding';
    case SpecialSelfWithholding = 'special_self_withholding';
    case SpecialRegimeEntity = 'special_regime_entity';
    case HealthProvider = 'health_provider';
    case PrivateSecurity = 'private_security';
    case TemporaryServices = 'temporary_services';

    public function label(): string
    {
        return match ($this) {
            self::NonTaxpayer => 'No Contribuyente',
            self::Exempt => 'Exento',
            self::NotSubjectWithholding => 'No Sujeto Retención',
            self::SpecialSelfWithholding => 'Autorretención Especial Renta',
            self::SpecialRegimeEntity => 'Entidad Régimen Tributario Especial',
            self::HealthProvider => 'IPS Habilitada',
            self::PrivateSecurity => 'Vigilancia Privada',
            self::TemporaryServices => 'Servicios Temporales',
        };
    }

    /** `legal` (calidad con soporte legal) o `sector` (habilitación sectorial). */
    public function category(): string
    {
        return match ($this) {
            self::HealthProvider, self::PrivateSecurity, self::TemporaryServices => 'sector',
            default => 'legal',
        };
    }
}
