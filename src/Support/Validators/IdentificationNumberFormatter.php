<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Support\Validators;

/**
 * Formateador y validador de números de identificación.
 */
final class IdentificationNumberFormatter
{
    private const ALPHANUMERIC_TYPES = [
        '41',
        '42',
        '50',
    ];

    public static function format(string|int $identificationNumber, string $identificationType): string
    {
        $value = trim((string) $identificationNumber);
        $value = preg_replace('/\s+/', '', $value) ?? '';
        $value = strtoupper($value);

        if (self::isAlphanumericType($identificationType)) {
            $value = preg_replace('/[^A-Z0-9\-]/', '', $value) ?? '';
        } else {
            $value = preg_replace('/[^0-9]/', '', $value) ?? '';
        }

        return $value;
    }

    public static function isValid(string $identificationNumber, string $identificationType): bool
    {
        if ($identificationNumber === '') {
            return false;
        }

        if (strlen($identificationNumber) < 3) {
            return false;
        }

        if (strlen($identificationNumber) > 20) {
            return false;
        }

        return true;
    }

    public static function formatAndValidate(string|int $identificationNumber, string $identificationType): string
    {
        $formatted = self::format($identificationNumber, $identificationType);

        if (! self::isValid($formatted, $identificationType)) {
            throw new \Exception("El número de identificación '{$identificationNumber}' no es válido.");
        }

        return $formatted;
    }

    /**
     * Si el número solo trae caracteres que `format()` puede limpiar sin cambiar
     * su sentido: dígitos y separadores (puntos, guiones, espacios) y, solo en los
     * tipos alfanuméricos, letras. Con letras en un tipo numérico `format()` las
     * quitaría y el número terminaría siendo otro (p. ej. "10A07B" → "1007").
     */
    public static function hasValidCharacters(string|int $identificationNumber, string $identificationType): bool
    {
        $pattern = self::isAlphanumericType($identificationType)
            ? '/^[0-9A-Za-z.\-\s]+$/'
            : '/^[0-9.\-\s]+$/';

        return preg_match($pattern, trim((string) $identificationNumber)) === 1;
    }

    private static function isAlphanumericType(string $identificationType): bool
    {
        return in_array($identificationType, self::ALPHANUMERIC_TYPES, true);
    }
}
