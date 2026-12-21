<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\QueryException;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\CreateThirdPartiesFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\CreateThirdPartiesFromCatalogResult;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyBatchItemResult;
use Sodeker\ThirdParties\ThirdParties\Application\Services\StoreThirdPartyFromPreparedService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesFromCatalogService;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

/**
 * Crea un lote de terceros con las reglas de negocio de Suite (las mismas de la
 * web y de la validación por lote). Es el núcleo que reutilizan la API
 * (POST third-parties/store, modo atómico) y la futura importación desde Excel
 * (modo parcial, con el número de fila como `ref`).
 *
 *  1. Valida todo el lote de una vez (ValidateThirdPartiesFromCatalogService).
 *  2. Atómico: si alguno es inválido, no crea nada.
 *     Parcial: crea los válidos y reporta los inválidos.
 *  3. Crea en bloques, con una transacción por bloque (atómico: una sola).
 *  4. Los que ya existían quedan como `existing`, sin crear otro. Si otra
 *     petición crea el mismo tercero entre la validación y la inserción, el
 *     índice único lo detecta y también queda como `existing`.
 */
final class CreateThirdPartiesFromCatalogHandler
{
    /** SQLSTATE de PostgreSQL para violación de índice único. */
    private const UNIQUE_VIOLATION = '23505';

    public function __construct(
        private readonly ValidateThirdPartiesFromCatalogService $validateThirdParties,
        private readonly StoreThirdPartyFromPreparedService $storeThirdParty,
        private readonly ThirdPartyRepositoryInterface $thirdParties,
        // El resolvedor, no la conexión: el handler se construye antes de que
        // tenant.api apunte la conexión "tenant" a la base del cliente.
        private readonly ConnectionResolverInterface $connections,
        private readonly int $chunkSize,
        private readonly string $connectionName = 'tenant',
    ) {}

    public function handle(CreateThirdPartiesFromCatalogCommand $command): CreateThirdPartiesFromCatalogResult
    {
        $results = $this->validateThirdParties->validateMany($command->thirdParties, $command->creationSource);

        $hasInvalid = array_filter($results, static fn (ThirdPartyBatchItemResult $r): bool => $r->isInvalid()) !== [];
        if ($command->atomic && $hasInvalid) {
            return new CreateThirdPartiesFromCatalogResult($results);
        }

        $toCreate = array_keys(array_filter(
            $results,
            static fn (ThirdPartyBatchItemResult $r): bool => $r->status === ThirdPartyBatchItemResult::VALID,
        ));

        // Atómico: todo o nada en una transacción. Parcial: una por bloque, para
        // que un archivo grande no sostenga una transacción larga.
        $chunks = $command->atomic ? [$toCreate] : array_chunk($toCreate, max(1, $this->chunkSize));

        foreach ($chunks as $chunk) {
            if ($chunk === []) {
                continue;
            }

            $this->tenant()->transaction(function () use ($chunk, $command, &$results): void {
                foreach ($chunk as $index) {
                    $results[$index] = $this->create($results[$index], $command);
                }
            });
        }

        return new CreateThirdPartiesFromCatalogResult(array_values($results));
    }

    private function create(ThirdPartyBatchItemResult $item, CreateThirdPartiesFromCatalogCommand $command): ThirdPartyBatchItemResult
    {
        try {
            // Transacción anidada (savepoint): si este tercero choca con el índice
            // único, se revierte solo él y el resto del bloque sigue.
            $created = $this->tenant()->transaction(
                fn (): array => $this->storeThirdParty->execute($item->prepared ?? [], $command->actorUuid, $command->creationSource),
            );

            return $item->withStatus(ThirdPartyBatchItemResult::CREATED, $created['search_name']);
        } catch (QueryException $e) {
            $existing = $this->createdMeanwhile($item, $e);
            if ($existing === null) {
                throw $e;
            }

            return $item->withStatus(ThirdPartyBatchItemResult::EXISTING, $existing);
        }
    }

    private function tenant(): ConnectionInterface
    {
        return $this->connections->connection($this->connectionName);
    }

    /** search_name del tercero que otra petición creó con el mismo número, si es eso lo que pasó. */
    private function createdMeanwhile(ThirdPartyBatchItemResult $item, QueryException $e): ?string
    {
        $number = $item->identificationNumber;
        if ((string) $e->getCode() !== self::UNIQUE_VIOLATION || $number === null) {
            return null;
        }

        $existing = $this->thirdParties->findStatusesByIdentificationNumbers([$number])[$number] ?? null;
        if ($existing === null || $existing['status'] === ThirdPartyStatus::Inactive->value) {
            return null;
        }

        return $existing['search_name'];
    }
}
