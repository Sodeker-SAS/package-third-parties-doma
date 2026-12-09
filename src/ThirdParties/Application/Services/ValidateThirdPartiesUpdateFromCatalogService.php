<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyBatchItemResult;
use Sodeker\ThirdParties\ThirdParties\Contracts\ValidateThirdPartiesUpdateFromCatalogContract;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyCatalogSnapshotRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\Services\PrepareThirdPartyFromCatalogService;

/**
 * Valida un lote de actualizaciones de terceros existentes sin guardar nada.
 * Cada tercero se busca por su número de identificación (todo el lote en una
 * sola lectura) y pasa por ValidateThirdPartyUpdateFromCatalogService. Lo usan
 * POST third-parties/update/validate y la actualización por lotes
 * (UpdateThirdPartiesFromCatalogHandler), que reutiliza lo ya validado.
 *
 * Cada elemento puede traer `ref`, que se devuelve tal cual; si no lo trae, el
 * `ref` es su posición en el lote.
 *
 * Por tercero, el resultado es:
 *  - unchanged: lo enviado no cambia nada.
 *  - changed:   se puede actualizar; `changes` dice qué campos cambian.
 *  - invalid:   con sus errores. También si no existe, si está inactivo o si
 *               repite el número de otro del lote.
 */
final class ValidateThirdPartiesUpdateFromCatalogService implements ValidateThirdPartiesUpdateFromCatalogContract
{
    public function __construct(
        private readonly ValidateThirdPartyUpdateFromCatalogService $validateThirdParty,
        private readonly ThirdPartyCatalogSnapshotRepositoryInterface $snapshots,
    ) {}

    /**
     * @param  list<mixed>  $thirdParties
     * @return array{valid: bool, results: list<array<string, mixed>>}
     */
    public function execute(array $thirdParties): array
    {
        $results = $this->validateMany($thirdParties);

        return [
            'valid' => array_filter($results, static fn (ThirdPartyBatchItemResult $r): bool => $r->isInvalid()) === [],
            'results' => array_map(static fn (ThirdPartyBatchItemResult $r): array => $r->toArray(), $results),
        ];
    }

    /**
     * @param  list<mixed>  $thirdParties
     * @return list<ThirdPartyBatchItemResult>
     */
    public function validateMany(array $thirdParties): array
    {
        $items = array_values($thirdParties);

        $numbers = [];
        foreach ($items as $index => $item) {
            if (is_array($item)) {
                $numbers[$index] = PrepareThirdPartyFromCatalogService::normalizedIdentificationNumber(
                    ValidateThirdPartiesFromCatalogService::withoutRef($item),
                );
            }
        }

        $distinct = array_values(array_unique(array_filter($numbers, static fn (string $n): bool => $n !== '')));
        $stored = $distinct === [] ? [] : $this->snapshots->findByIdentificationNumbers($distinct);

        $results = [];
        $refByIdentification = [];

        foreach ($items as $index => $item) {
            $ref = ValidateThirdPartiesFromCatalogService::refOf($item, $index);

            if (! is_array($item)) {
                $results[] = new ThirdPartyBatchItemResult($ref, null, ThirdPartyBatchItemResult::INVALID, ['Cada tercero debe ser un objeto.']);

                continue;
            }

            $number = $numbers[$index];
            if ($number === '') {
                $results[] = new ThirdPartyBatchItemResult($ref, null, ThirdPartyBatchItemResult::INVALID, ['El número de identificación es obligatorio para actualizar un tercero.']);

                continue;
            }

            // Dos elementos con el mismo número actualizarían dos veces el mismo tercero.
            if (isset($refByIdentification[$number])) {
                $results[] = new ThirdPartyBatchItemResult($ref, $number, ThirdPartyBatchItemResult::INVALID, ["El número de identificación {$number} está repetido en el lote (ref {$refByIdentification[$number]})."]);

                continue;
            }
            $refByIdentification[$number] = $ref;

            $current = $stored[$number] ?? null;
            if ($current === null) {
                $results[] = new ThirdPartyBatchItemResult($ref, $number, ThirdPartyBatchItemResult::INVALID, ["No existe un tercero con identificación: {$number}"]);

                continue;
            }

            if (! $current->active) {
                $results[] = new ThirdPartyBatchItemResult($ref, $number, ThirdPartyBatchItemResult::INVALID, ["Tercero inactivo: {$number}, no se puede actualizar."]);

                continue;
            }

            $validation = $this->validateThirdParty->execute($current, ValidateThirdPartiesFromCatalogService::withoutRef($item));
            if (! $validation->isValid()) {
                $results[] = new ThirdPartyBatchItemResult($ref, $number, ThirdPartyBatchItemResult::INVALID, $validation->errors);

                continue;
            }

            $results[] = new ThirdPartyBatchItemResult(
                $ref,
                $number,
                $validation->hasChanges() ? ThirdPartyBatchItemResult::CHANGED : ThirdPartyBatchItemResult::UNCHANGED,
                [],
                isset($current->resolved['search_name']) ? (string) $current->resolved['search_name'] : null,
                null,
                $validation,
            );
        }

        return $results;
    }
}
