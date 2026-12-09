<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Handlers;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Sodeker\ThirdParties\ThirdParties\Application\Commands\UpdateThirdPartiesFromCatalogCommand;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\CreateThirdPartiesFromCatalogResult;
use Sodeker\ThirdParties\ThirdParties\Application\DTOs\ThirdPartyBatchItemResult;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ApplyThirdPartyUpdateService;
use Sodeker\ThirdParties\ThirdParties\Application\Services\ValidateThirdPartiesUpdateFromCatalogService;

/**
 * Actualiza un lote de terceros existentes con las reglas de Suite (las mismas
 * de POST third-parties/update/validate). Lo usa POST third-parties/update.
 *
 *  1. Valida todo el lote de una vez (ValidateThirdPartiesUpdateFromCatalogService).
 *  2. Todo o nada: si alguno es inválido, no guarda ninguno.
 *  3. Guarda en una sola transacción solo los que cambian; los que no cambian
 *     no se escriben ni dejan evento en el historial.
 *
 * Los cambios se calculan contra el tercero leído en esta misma petición, justo
 * antes de guardar, y se escriben campo por campo: si otra petición cambió entre
 * tanto otro campo del tercero, ese campo se conserva.
 */
final class UpdateThirdPartiesFromCatalogHandler
{
    public function __construct(
        private readonly ValidateThirdPartiesUpdateFromCatalogService $validateThirdParties,
        private readonly ApplyThirdPartyUpdateService $applyThirdPartyUpdate,
        // El resolvedor, no la conexión: el handler se construye antes de que
        // tenant.api apunte la conexión "tenant" a la base del cliente.
        private readonly ConnectionResolverInterface $connections,
        private readonly string $connectionName = 'tenant',
    ) {}

    public function handle(UpdateThirdPartiesFromCatalogCommand $command): CreateThirdPartiesFromCatalogResult
    {
        $results = $this->validateThirdParties->validateMany($command->thirdParties);

        $hasInvalid = array_filter($results, static fn (ThirdPartyBatchItemResult $r): bool => $r->isInvalid()) !== [];
        $toUpdate = array_keys(array_filter(
            $results,
            static fn (ThirdPartyBatchItemResult $r): bool => $r->status === ThirdPartyBatchItemResult::CHANGED,
        ));

        if ($hasInvalid || $toUpdate === []) {
            return new CreateThirdPartiesFromCatalogResult($results);
        }

        $this->tenant()->transaction(function () use ($toUpdate, $command, &$results): void {
            foreach ($toUpdate as $index) {
                $item = $results[$index];
                $searchName = $this->applyThirdPartyUpdate->execute($item->update->current, $item->update, $command->actorUuid);
                $results[$index] = $item->withStatus(ThirdPartyBatchItemResult::UPDATED, $searchName);
            }
        });

        return new CreateThirdPartiesFromCatalogResult(array_values($results));
    }

    private function tenant(): ConnectionInterface
    {
        return $this->connections->connection($this->connectionName);
    }
}
