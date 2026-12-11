<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\EmailRepositoryInterface;

/**
 * Maestra de correos (`shd_emails`). Mismo comportamiento que el módulo Emails
 * de Suite: buscar o crear por la descripción exacta (sin distinguir
 * mayúsculas) y activar el que estaba inactivo; nunca se duplica.
 */
final class QueryEmailRepository implements EmailRepositoryInterface
{
    /** Correo marcador de la importación: existe, pero nunca se ofrece en el buscador. */
    private const UNASSIGNED_EMAIL = 'SIN ASIGNAR';

    public function __construct(private readonly string $connection) {}

    public function findOrCreate(string $description, string $actorUuid): array
    {
        $description = trim($description);
        $existing = $this->db()->table('shd_emails')
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(TRIM(description)) = ?', [mb_strtolower($description)])
            ->first();

        if ($existing !== null) {
            if ((string) $existing->status !== '1') {
                $this->db()->table('shd_emails')->where('id', $existing->id)->update(['status' => '1', 'updated_by' => $actorUuid, 'updated_at' => now()]);
            }

            return ['id' => (int) $existing->id, 'uuid' => (string) $existing->uuid, 'description' => (string) $existing->description];
        }

        $uuid = (string) Str::ulid();
        $id = $this->db()->table('shd_emails')->insertGetId([
            'uuid' => $uuid,
            'description' => $description,
            'status' => '1',
            'created_by' => $actorUuid,
            'updated_by' => $actorUuid,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['id' => (int) $id, 'uuid' => $uuid, 'description' => $description];
    }

    public function byIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = [];
        foreach ($this->db()->table('shd_emails')->whereNull('deleted_at')->whereIn('id', $ids)->get() as $row) {
            $item = [];
            foreach ((array) $row as $key => $value) {
                $item[Str::camel((string) $key)] = $value;
            }
            $rows[] = $item;
        }

        return $rows;
    }

    private function db(): ConnectionInterface
    {
        return DB::connection($this->connection);
    }

    public function search(string $term, int $limit = 10): array
    {
        $term = mb_strtolower(trim($term));
        if ($term === '') {
            return [];
        }

        return DB::connection($this->connection)->table('shd_emails')
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(description) LIKE ?', ['%'.$term.'%'])
            ->whereRaw('UPPER(TRIM(description)) <> ?', [self::UNASSIGNED_EMAIL])
            ->orderBy('description')
            ->limit(max(1, min($limit, 50)))
            ->get(['id', 'description', 'status'])
            ->map(static fn (object $row): array => ['id' => (int) $row->id, 'description' => (string) $row->description, 'status' => (string) $row->status])
            ->all();
    }
}
