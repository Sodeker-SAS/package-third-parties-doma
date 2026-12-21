<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Services\PrepareThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\PrepareThirdPartyFromCatalogResult;
use Illuminate\Support\Facades\Validator;

/**
 * Validación completa de un tercero recibido por la API con catálogos por código.
 * Es la ÚNICA fuente de reglas del tercero para las integraciones: la usan
 * POST third-parties/store (antes de crear) y POST third-parties/store/validate
 * (sin crear), así que las apps hijas validan exactamente con lo mismo que crea.
 *
 * Junta en una sola lista, en este orden:
 *  1. Reglas de forma y obligatoriedad según los tipos de tercero
 *     (ResolveThirdPartyApiFormRulesService).
 *  2. Reglas de catálogo y negocio (PrepareThirdPartyFromCatalogService): códigos
 *     inexistentes, DV, combinación de regímenes, tercero ya existente. Solo se
 *     aplican a los campos que pasaron el punto 1, para no repetir errores.
 *
 * No es `final` para poder sustituirlo en las pruebas de la validación por lote.
 */
class ValidateThirdPartyFromCatalogService
{
    public function __construct(
        private readonly ResolveThirdPartyApiFormRulesService $rules,
        private readonly PrepareThirdPartyFromCatalogService $prepare,
    ) {}

    /**
     * @param  array<string, mixed>  $thirdParty  tercero en snake_case, catálogos por código
     * @param  bool  $import  importación: el tercero puede no traer tipos y trae su estado
     */
    public function execute(array $thirdParty, bool $import = false): PrepareThirdPartyFromCatalogResult
    {
        $thirdParty = self::numbersAsText($thirdParty);
        $rules = $this->rules->execute($thirdParty, $import);
        $validator = Validator::make($thirdParty, $rules, $this->rules->messages(), $this->rules->attributes());

        $errors = array_values($validator->errors()->all());

        // Solo los campos conocidos y sin error siguen a la resolución de catálogos.
        $knownFields = array_flip(array_map(
            static fn (string $field): string => explode('.', $field)[0],
            array_keys($rules),
        ));
        $validFields = array_intersect_key($validator->valid(), $knownFields);

        $prepared = $this->prepare->execute($validFields);

        // Si ya existe un tercero vigente con ese número, no se va a crear: lo que
        // falte en el cuerpo no importa y el resultado es "ya existe".
        if ($prepared->alreadyExists) {
            return $prepared;
        }

        $errors = array_merge($errors, $prepared->errors);

        if ($errors !== []) {
            return new PrepareThirdPartyFromCatalogResult(false, $errors, null, $prepared->identificationNumber);
        }

        return $prepared;
    }

    /**
     * Precarga, en una sola consulta, qué terceros de un lote ya existen.
     *
     * @param  iterable<mixed>  $thirdParties
     */
    public function primeExisting(iterable $thirdParties): void
    {
        $normalized = [];
        foreach ($thirdParties as $thirdParty) {
            if (is_array($thirdParty)) {
                $normalized[] = self::numbersAsText($thirdParty);
            }
        }

        $this->prepare->primeExisting($normalized);
    }

    /**
     * Los códigos y textos que llegan como número JSON (`"country": 169`,
     * `"region_id": 11`) se toman como texto, igual que si vinieran entre
     * comillas: las reglas piden texto y un cliente no debe fallar por eso.
     *
     * @param  array<string, mixed>  $thirdParty
     * @return array<string, mixed>
     */
    public static function numbersAsText(array $thirdParty): array
    {
        $asText = static fn (mixed $value): mixed => is_int($value) || is_float($value) ? (string) $value : $value;

        foreach ($thirdParty as $field => $value) {
            $thirdParty[$field] = $asText($value);
        }
        foreach (['third_party_types', 'tax_regime_types'] as $list) {
            if (is_array($thirdParty[$list] ?? null)) {
                $thirdParty[$list] = array_map($asText, $thirdParty[$list]);
            }
        }
        if (is_array($thirdParty['emails'] ?? null)) {
            $thirdParty['emails'] = array_map(
                static fn (mixed $row): mixed => is_array($row) ? array_map($asText, $row) : $row,
                $thirdParty['emails'],
            );
        }

        return $thirdParty;
    }
}
