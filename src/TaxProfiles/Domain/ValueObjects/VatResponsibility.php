<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

/**
 * Responsabilidad frente al IVA. Sin valor (null) = sin determinar; el valor `0`
 * heredado («Sin asignar») también se lee como sin determinar.
 */
enum VatResponsibility: string
{
    case Responsible = '1';
    case NotResponsible = '2';

    public static function fromNullable(mixed $value): ?self
    {
        return $value === null ? null : self::tryFrom((string) $value);
    }

    public function label(): string
    {
        return match ($this) {
            self::Responsible => 'Responsable de IVA',
            self::NotResponsible => 'No responsable de IVA',
        };
    }
}
