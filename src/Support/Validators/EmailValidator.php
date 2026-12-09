<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Support\Validators;

/**
 * Validador de correos electrónicos con TLDs válidos.
 */
final class EmailValidator
{
    private const VALID_TLDS = [
        'com', 'co', 'net', 'org', 'edu', 'gov', 'io', 'app', 'dev', 'es',
        'mx', 'ar', 'cl', 'uk', 'de', 'fr', 'it', 'us', 'info', 'biz', 'store',
    ];

    public static function isRFCValid(string $email): bool
    {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function hasValidTLD(string $email): bool
    {
        if (! str_contains($email, '.')) {
            return false;
        }

        $parts = explode('.', $email);
        $tld = strtolower(end($parts));

        return in_array($tld, self::VALID_TLDS, true);
    }

    public static function isValidEmail(string $email): bool
    {
        return self::isRFCValid($email) && self::hasValidTLD($email);
    }

    public static function validateOrFail(string $email, string $fieldName = 'correo'): void
    {
        if (trim($email) === '') {
            return;
        }

        if (! self::isRFCValid($email)) {
            throw new \Exception("El {$fieldName} tiene un formato incorrecto.");
        }

        if (! self::hasValidTLD($email)) {
            throw new \Exception("El dominio o extensión del {$fieldName} no es válido.");
        }
    }

    /**
     * @param  array<string, string>  $emails
     */
    public static function validateMultipleOrFail(array $emails): void
    {
        foreach ($emails as $fieldName => $email) {
            if (trim($email) === '') {
                continue;
            }

            self::validateOrFail($email, $fieldName);
        }
    }
}
