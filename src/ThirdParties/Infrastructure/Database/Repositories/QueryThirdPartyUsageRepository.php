<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\Support\Database\TableReferences;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyUsageRepositoryInterface;

/**
 * Quién referencia al tercero. Descubre quién apunta a `shd_third_parties.id`
 * leyendo las llaves foráneas de la base (solo para el tercero que se intenta
 * eliminar), así que un módulo nuevo que declare su llave queda cubierto sin tocar
 * el paquete. Se le suman las referencias sin llave foránea de la configuración.
 *
 * - Las tablas del propio tercero (prefijos configurados: correos, adjuntos, tipos,
 *   perfil tributario…) no cuentan como uso: se borran lógicamente con él.
 * - Las tablas de sus extensiones (p. ej. `irs_employees`) tampoco: cada extensión
 *   revisa si sus datos se usan y se borra con el tercero.
 * - Una fila con borrado lógico no cuenta como uso.
 * - Las referencias se leen una vez por base y por petición (registro `scoped`).
 */
final class QueryThirdPartyUsageRepository implements ThirdPartyUsageRepositoryInterface
{
    private const TABLE = 'shd_third_parties';

    /** @var array<string, array{uses: list<array{table: string, column: string, softDeletes: bool}>, own: list<array{table: string, column: string, softDeletes: bool}>}> por base */
    private array $referencesByDatabase = [];

    /**
     * @param  list<string>  $ownTablePrefixes  tablas del propio tercero
     * @param  array<string, list<string>|string>  $extraReferences  tabla => columnas sin llave foránea
     * @param  list<string>  $extensionTables  tablas de las extensiones del tercero
     */
    public function __construct(
        private readonly string $connection,
        private readonly array $ownTablePrefixes,
        private readonly array $extraReferences,
        private readonly array $extensionTables = [],
    ) {}

    public function isInUse(int $thirdPartyId): bool
    {
        return TableReferences::anyLive($this->db(), $this->references()['uses'], [$thirdPartyId]);
    }

    public function softDeleteOwnRecords(int $thirdPartyId, \DateTimeInterface $at): void
    {
        TableReferences::softDelete($this->db(), $this->references()['own'], [$thirdPartyId], $at);
    }

    /** @return array{uses: list<array{table: string, column: string, softDeletes: bool}>, own: list<array{table: string, column: string, softDeletes: bool}>} */
    private function references(): array
    {
        $db = $this->db();

        return $this->referencesByDatabase[(string) $db->getDatabaseName()] ??= $this->classify(
            TableReferences::to($db, self::TABLE, $this->extraReferences),
        );
    }

    /**
     * @param  list<array{table: string, column: string, softDeletes: bool}>  $references
     * @return array{uses: list<array{table: string, column: string, softDeletes: bool}>, own: list<array{table: string, column: string, softDeletes: bool}>}
     */
    private function classify(array $references): array
    {
        $classified = ['uses' => [], 'own' => []];

        foreach ($references as $reference) {
            if (in_array($reference['table'], $this->extensionTables, true)) {
                continue;
            }

            $classified[$this->isOwnTable($reference['table']) ? 'own' : 'uses'][] = $reference;
        }

        return $classified;
    }

    private function isOwnTable(string $table): bool
    {
        foreach ($this->ownTablePrefixes as $prefix) {
            if ($prefix !== '' && str_starts_with($table, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function db(): ConnectionInterface
    {
        return DB::connection($this->connection);
    }
}
