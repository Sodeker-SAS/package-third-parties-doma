<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Support\Validators;

/**
 * Validador para el Dígito de Verificación (DV) según algoritmo oficial de la DIAN.
 */
final class DVValidator
{
    public static function calcularDV(string|int $nit): ?int
    {
        if (empty($nit) || ! is_numeric($nit)) {
            return null;
        }

        $pesos = [3, 7, 13, 17, 19, 23, 29, 37, 41, 43, 47, 53, 59, 67, 71];
        $nitStr = trim((string) $nit);
        $len = strlen($nitStr);

        $suma = 0;
        $pesoIndex = 0;

        for ($i = $len - 1; $i >= 0; $i--) {
            $digito = (int) $nitStr[$i];
            $peso = $pesos[$pesoIndex];
            $suma += $digito * $peso;
            $pesoIndex++;
        }

        $residuo = $suma % 11;

        return $residuo > 1 ? 11 - $residuo : $residuo;
    }

    public static function validarDV(string|int $nit, string|int|null $dvIngresado): bool
    {
        if ($dvIngresado === null || $dvIngresado === '') {
            return true;
        }

        $dvCalculado = self::calcularDV($nit);

        return (int) $dvIngresado === $dvCalculado;
    }

    public static function validarDVOrFail(string|int $nit, string|int|null $dvIngresado, string $nombreCampo = 'DV'): void
    {
        if (! self::validarDV($nit, $dvIngresado)) {
            throw new \Exception("{$nombreCampo} no coincide con el número de identificación.");
        }
    }
}
