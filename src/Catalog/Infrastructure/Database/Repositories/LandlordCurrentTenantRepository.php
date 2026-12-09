<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Catalog\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\Catalog\Domain\Repositories\CurrentTenantRepositoryInterface;

/**
 * La empresa en uso es la dueña de la base a la que apunta la conexión tenant.
 * Funciona igual en una petición, una cola o un comando, sin leer la sesión.
 * Lee el landlord solo para saber quién es y qué apps tiene contratadas.
 */
final class LandlordCurrentTenantRepository implements CurrentTenantRepositoryInterface
{
    /** La Suite no se contrata: toda empresa la tiene. */
    private const SUITE_SLUG = 'suite';

    private bool $resolved = false;

    private ?int $id = null;

    /** @var list<string>|null */
    private ?array $appSlugs = null;

    public function __construct(
        private readonly string $tenantConnection,
        private readonly string $landlordConnection,
    ) {}

    public function id(): ?int
    {
        if (! $this->resolved) {
            $database = DB::connection($this->tenantConnection)->getDatabaseName();
            $id = DB::connection($this->landlordConnection)
                ->table('tenants')
                ->where('db_database', $database)
                ->value('id');
            $this->id = $id === null ? null : (int) $id;
            $this->resolved = true;
        }

        return $this->id;
    }

    public function contractedAppSlugs(): array
    {
        if ($this->appSlugs !== null) {
            return $this->appSlugs;
        }

        $tenantId = $this->id();
        $slugs = $tenantId === null ? [] : DB::connection($this->landlordConnection)
            ->table('tenant_apps as ta')
            ->join('apps as a', 'a.id', '=', 'ta.app_id')
            ->where('ta.tenant_id', $tenantId)
            ->where('ta.status', '1')
            ->pluck('a.slug')
            ->map(static fn (mixed $slug): string => (string) $slug)
            ->all();

        return $this->appSlugs = array_values(array_unique([self::SUITE_SLUG, ...$slugs]));
    }
}
