<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyUsageRepositoryInterface;

/**
 * Busca si otro registro de la empresa referencia al tercero. Descubre quién
 * apunta a `shd_third_parties.id` leyendo las llaves foráneas de la base (la
 * idea del verificador de sucursales de Suite, pero solo para el tercero que se
 * intenta eliminar), así que un módulo nuevo que declare su llave queda
 * cubierto sin tocar el paquete. Se le suman las referencias sin
 * llave foránea declaradas en la configuración.
 *
 * - No cuentan las tablas del propio tercero (prefijos configurados: correos,
 *   adjuntos, tipos, perfil tributario…).
 * - Una fila con borrado lógico no cuenta como uso.
 * - Las referencias se leen una vez por base y por petición (registro `scoped`).
 */
final class QueryThirdPartyUsageRepository implements ThirdPartyUsageRepositoryInterface
{
    private const TABLE = 'shd_third_parties';

    private const SOFT_DELETE_COLUMN = 'deleted_at';

    /** @var array<string, list<array{table: string, column: string, softDeletes: bool}>> por base */
    private array $referencesByDatabase = [];

    /**
     * @param  list<string>  $ignoredTablePrefixes  tablas del propio tercero
     * @param  array<string, list<string>|string>  $extraReferences  tabla => columnas sin llave foránea
     */
    public function __construct(
        private readonly string $connection,
        private readonly array $ignoredTablePrefixes,
        private readonly array $extraReferences,
    ) {}

    public function isInUse(int $thirdPartyId): bool
    {
        foreach ($this->references() as $reference) {
            $query = $this->db()->table($reference['table'])->where($reference['column'], $thirdPartyId);

            if ($reference['softDeletes']) {
                $query->whereNull(self::SOFT_DELETE_COLUMN);
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{table: string, column: string, softDeletes: bool}> */
    private function references(): array
    {
        $db = $this->db();

        return $this->referencesByDatabase[(string) $db->getDatabaseName()] ??= $this->discover($db);
    }

    /** @return list<array{table: string, column: string, softDeletes: bool}> */
    private function discover(ConnectionInterface $db): array
    {
        $schema = $db->getSchemaBuilder();
        $found = [];

        foreach ($this->foreignKeys($db) as [$table, $column]) {
            $found["{$table}.{$column}"] = [$table, $column];
        }

        foreach ($this->extraReferences as $table => $columns) {
            if (! $schema->hasTable($table)) {
                continue;
            }
            foreach ((array) $columns as $column) {
                if ($schema->hasColumn($table, $column)) {
                    $found["{$table}.{$column}"] = [$table, $column];
                }
            }
        }

        $references = [];
        foreach ($found as [$table, $column]) {
            if ($table === self::TABLE || $this->isOwnTable($table)) {
                continue;
            }

            $references[] = [
                'table' => $table,
                'column' => $column,
                'softDeletes' => $schema->hasColumn($table, self::SOFT_DELETE_COLUMN),
            ];
        }

        return $references;
    }

    /**
     * Columnas que tienen llave foránea hacia `shd_third_parties.id`.
     *
     * @return list<array{0: string, 1: string}> [tabla, columna]
     */
    private function foreignKeys(ConnectionInterface $db): array
    {
        if ($db->getDriverName() === 'pgsql') {
            // Catálogo de PostgreSQL (pg_constraint): mucho más rápido que
            // information_schema en una base con cientos de tablas.
            $rows = $db->select(<<<'SQL'
                SELECT cl.relname AS table_name, att.attname AS column_name
                FROM pg_constraint con
                JOIN pg_class cl ON cl.oid = con.conrelid
                JOIN pg_namespace ns ON ns.oid = cl.relnamespace
                JOIN pg_class ref ON ref.oid = con.confrelid
                JOIN pg_attribute att ON att.attrelid = con.conrelid AND att.attnum = con.conkey[1]
                JOIN pg_attribute refatt ON refatt.attrelid = con.confrelid AND refatt.attnum = con.confkey[1]
                WHERE con.contype = 'f'
                    AND ref.relname = ?
                    AND refatt.attname = 'id'
                    AND array_length(con.conkey, 1) = 1
                    AND ns.nspname = current_schema()
                SQL, [self::TABLE]);

            return array_map(static fn (object $row): array => [(string) $row->table_name, (string) $row->column_name], $rows);
        }

        // Otros motores (las pruebas usan SQLite): se recorren las tablas.
        $schema = $db->getSchemaBuilder();
        $keys = [];
        foreach ($schema->getTableListing(schemaQualified: false) as $table) {
            foreach ($schema->getForeignKeys($table) as $foreignKey) {
                if ($foreignKey['foreign_table'] === self::TABLE && $foreignKey['foreign_columns'] === ['id'] && count($foreignKey['columns']) === 1) {
                    $keys[] = [(string) $table, (string) $foreignKey['columns'][0]];
                }
            }
        }

        return $keys;
    }

    private function isOwnTable(string $table): bool
    {
        foreach ($this->ignoredTablePrefixes as $prefix) {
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
