<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Support\Database;

use Illuminate\Database\ConnectionInterface;

/**
 * Quién apunta al `id` de una tabla: las columnas con llave foránea hacia ella (leídas
 * del catálogo de la base) más las declaradas sin llave foránea, si existen en la base.
 * Lo usan la guarda de borrado del tercero y la de sus extensiones (p. ej. el
 * colaborador): un módulo nuevo que declare su llave queda cubierto sin tocar el paquete.
 */
final class TableReferences
{
    private const SOFT_DELETE_COLUMN = 'deleted_at';

    /**
     * @param  array<string, list<string>|string>  $extraReferences  tabla => columnas sin llave foránea
     * @return list<array{table: string, column: string, softDeletes: bool}>
     */
    public static function to(ConnectionInterface $db, string $table, array $extraReferences = []): array
    {
        $schema = $db->getSchemaBuilder();
        $found = [];

        foreach (self::foreignKeys($db, $table) as [$referencing, $column]) {
            $found["{$referencing}.{$column}"] = [$referencing, $column];
        }

        foreach ($extraReferences as $referencing => $columns) {
            if (! $schema->hasTable($referencing)) {
                continue;
            }
            foreach ((array) $columns as $column) {
                if ($schema->hasColumn($referencing, $column)) {
                    $found["{$referencing}.{$column}"] = [$referencing, $column];
                }
            }
        }

        $references = [];
        foreach ($found as [$referencing, $column]) {
            if ($referencing === $table) {
                continue;
            }

            $references[] = [
                'table' => $referencing,
                'column' => $column,
                'softDeletes' => $schema->hasColumn($referencing, self::SOFT_DELETE_COLUMN),
            ];
        }

        return $references;
    }

    /**
     * ¿Alguna fila vigente de esas referencias apunta a esos ids? Las filas con borrado
     * lógico no cuentan.
     *
     * @param  list<array{table: string, column: string, softDeletes: bool}>  $references
     * @param  list<int>  $ids
     */
    public static function anyLive(ConnectionInterface $db, array $references, array $ids): bool
    {
        if ($ids === []) {
            return false;
        }

        foreach ($references as $reference) {
            $query = $db->table($reference['table'])->whereIn($reference['column'], $ids);

            if ($reference['softDeletes']) {
                $query->whereNull(self::SOFT_DELETE_COLUMN);
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Borrado lógico de las filas vigentes que apuntan a esos ids, en las referencias que
     * tienen `deleted_at`. Las que no lo tienen (bitácoras) se conservan.
     *
     * @param  list<array{table: string, column: string, softDeletes: bool}>  $references
     * @param  list<int>  $ids
     */
    public static function softDelete(ConnectionInterface $db, array $references, array $ids, \DateTimeInterface $at): void
    {
        if ($ids === []) {
            return;
        }

        foreach ($references as $reference) {
            if (! $reference['softDeletes']) {
                continue;
            }

            $db->table($reference['table'])
                ->whereIn($reference['column'], $ids)
                ->whereNull(self::SOFT_DELETE_COLUMN)
                ->update([self::SOFT_DELETE_COLUMN => $at]);
        }
    }

    /**
     * Columnas que tienen llave foránea hacia `<tabla>.id`.
     *
     * @return list<array{0: string, 1: string}> [tabla, columna]
     */
    private static function foreignKeys(ConnectionInterface $db, string $table): array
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
                SQL, [$table]);

            return array_map(static fn (object $row): array => [(string) $row->table_name, (string) $row->column_name], $rows);
        }

        // Otros motores (las pruebas usan SQLite): se recorren las tablas.
        $schema = $db->getSchemaBuilder();
        $keys = [];
        foreach ($schema->getTableListing(schemaQualified: false) as $listed) {
            foreach ($schema->getForeignKeys($listed) as $foreignKey) {
                if ($foreignKey['foreign_table'] === $table && $foreignKey['foreign_columns'] === ['id'] && count($foreignKey['columns']) === 1) {
                    $keys[] = [(string) $listed, (string) $foreignKey['columns'][0]];
                }
            }
        }

        return $keys;
    }
}
