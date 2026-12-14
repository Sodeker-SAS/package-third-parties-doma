<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

/**
 * Adapta el cuerpo de POST third-parties/create (contrato anterior, un solo
 * tercero) al de POST third-parties/store, para que pase por las mismas reglas y
 * se guarde igual que cualquier tercero de DOMA-183. Así quien todavía usa
 * /create (FileMaker) sigue enviando lo mismo y, cuando migre a /store, ya tiene
 * los datos como quedan.
 *
 * No pasan tal cual:
 * - `taxpayer_type`: antes se ignoraba y la persona se deducía del tipo de
 *   identificación. Ahora se toma si es PN o PJ (o su nombre: «persona natural»,
 *   «persona jurídica»); cualquier otro valor se descarta y la persona queda sin
 *   determinar.
 * - `tax_regime_types`: el catálogo usa el código de la DIAN, `O-xx` (letra O).
 *   Solo este endpoint sigue recibiendo el `0-xx` (cero) de antes y lo traduce;
 *   /store y los demás lo rechazan.
 *
 * Cada adaptación queda como aviso.
 */
final class AdaptLegacyThirdPartyPayloadService
{
    /**
     * @param  array<string, mixed>  $thirdParty  `third_party` del cuerpo anterior
     * @return array{payload: array<string, mixed>, notices: list<string>}
     */
    public function adapt(array $thirdParty): array
    {
        $notices = [];
        $payload = $thirdParty;

        $taxpayerType = $thirdParty['taxpayer_type'] ?? null;
        $raw = is_scalar($taxpayerType) ? trim((string) $taxpayerType) : '';
        unset($payload['taxpayer_type']);

        if ($raw === '') {
            $notices[] = 'No se envió taxpayer_type: el tercero quedó con la persona sin determinar (antes se deducía del tipo de identificación).';
        } else {
            $code = self::taxpayerTypeCode($raw);
            if ($code !== null) {
                $payload['taxpayer_type'] = $code;
            } else {
                $notices[] = "taxpayer_type «{$raw}» no es PN ni PJ: se ignoró y el tercero quedó con la persona sin determinar.";
            }
        }

        if (is_array($thirdParty['tax_regime_types'] ?? null)) {
            $translated = false;
            $payload['tax_regime_types'] = array_map(static function (mixed $code) use (&$translated): mixed {
                if (! is_scalar($code) || preg_match('/^0-/', trim((string) $code)) !== 1) {
                    return $code;
                }
                $translated = true;

                return 'O-'.substr(trim((string) $code), 2);
            }, $thirdParty['tax_regime_types']);

            if ($translated) {
                $notices[] = 'Las responsabilidades enviadas como 0-xx se guardaron con el código de la DIAN, O-xx (por ejemplo, O-13).';
            }
        }

        return ['payload' => $payload, 'notices' => $notices];
    }

    private static function taxpayerTypeCode(string $value): ?string
    {
        $normalized = strtoupper(strtr($value, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U']));

        return match (true) {
            $normalized === 'PN', str_contains($normalized, 'NATURAL') => 'PN',
            $normalized === 'PJ', str_contains($normalized, 'JURIDICA') => 'PJ',
            default => null,
        };
    }
}
