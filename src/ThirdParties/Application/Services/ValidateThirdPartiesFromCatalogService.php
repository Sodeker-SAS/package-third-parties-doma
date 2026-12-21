<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyBatchItemResult;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\PrepareThirdPartyFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\CreationSource;

/**
 * Valida un lote de terceros sin crear ninguno. Cada tercero pasa por
 * ValidateThirdPartyFromCatalogService —el mismo método de la creación— y recibe
 * TODOS sus errores. Lo usan POST third-parties/store/validate y la creación por
 * lotes (CreateThirdPartiesFromCatalogHandler), que reutiliza los datos ya
 * preparados en lugar de validar dos veces.
 *
 * Cada elemento puede traer `ref`, que se devuelve tal cual para que quien llama
 * relacione el resultado con su origen (el detalle de un comprobante, la fila de
 * un Excel…); si no lo trae, el `ref` es su posición en el lote.
 *
 * Por tercero, el resultado es:
 *  - valid:    se puede crear.
 *  - existing: ya hay un tercero vigente con ese número; no se crea otro.
 *  - invalid:  con sus errores. También si repite el número de otro del lote.
 */
final class ValidateThirdPartiesFromCatalogService implements ValidateThirdPartiesFromCatalogContract
{
    public function __construct(
        private readonly ValidateThirdPartyFromCatalogService $validateThirdParty,
    ) {}

    /**
     * @param  list<mixed>  $thirdParties
     * @return array{valid: bool, results: list<array<string, mixed>>}
     */
    public function execute(array $thirdParties, CreationSource $creationSource = CreationSource::Api): array
    {
        $results = $this->validateMany($thirdParties, $creationSource);

        return [
            'valid' => array_filter($results, static fn (ThirdPartyBatchItemResult $r): bool => $r->isInvalid()) === [],
            'results' => array_map(static fn (ThirdPartyBatchItemResult $r): array => $r->toArray(), $results),
        ];
    }

    /**
     * @param  list<mixed>  $thirdParties
     * @return list<ThirdPartyBatchItemResult>
     */
    public function validateMany(array $thirdParties, CreationSource $creationSource = CreationSource::Api): array
    {
        $import = $creationSource === CreationSource::Importado;
        $items = array_values($thirdParties);

        // Una sola consulta para saber cuáles ya existen, en lugar de una por tercero.
        $this->validateThirdParty->primeExisting(array_map(
            static fn (mixed $item): mixed => is_array($item) ? self::withoutRef($item) : $item,
            $items,
        ));

        $results = [];
        $refByIdentification = [];

        foreach ($items as $index => $item) {
            $ref = self::refOf($item, $index);

            if (! is_array($item)) {
                $results[] = new ThirdPartyBatchItemResult($ref, null, ThirdPartyBatchItemResult::INVALID, ['Cada tercero debe ser un objeto.']);

                continue;
            }

            $thirdParty = self::withoutRef($item);
            $validation = $this->validateThirdParty->execute($thirdParty, $import);
            $number = $validation->identificationNumber
                ?? self::nullIfEmpty(PrepareThirdPartyFromCatalogService::normalizedIdentificationNumber($thirdParty));

            if ($validation->alreadyExists) {
                $results[] = new ThirdPartyBatchItemResult($ref, $number, ThirdPartyBatchItemResult::EXISTING, [], $validation->existingSearchName);

                continue;
            }

            $result = $validation->success
                ? new ThirdPartyBatchItemResult($ref, $number, ThirdPartyBatchItemResult::VALID, [], $validation->prepared['search_name'] ?? null, $validation->prepared)
                : new ThirdPartyBatchItemResult($ref, $number, ThirdPartyBatchItemResult::INVALID, $validation->errors);

            // Dos elementos con el mismo número crearían dos veces el mismo tercero.
            if ($number !== null) {
                if (isset($refByIdentification[$number])) {
                    $result = $result->withError("El número de identificación {$number} está repetido en el lote (ref {$refByIdentification[$number]}).");
                } else {
                    $refByIdentification[$number] = $ref;
                }
            }

            $results[] = $result;
        }

        return $results;
    }

    public static function refOf(mixed $item, int $index): string
    {
        $ref = is_array($item) ? ($item['ref'] ?? null) : null;

        return is_scalar($ref) && trim((string) $ref) !== '' ? trim((string) $ref) : (string) $index;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public static function withoutRef(array $item): array
    {
        unset($item['ref']);

        return $item;
    }

    private static function nullIfEmpty(string $value): ?string
    {
        return $value === '' ? null : $value;
    }
}
