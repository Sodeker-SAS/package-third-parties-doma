<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\AppBaseUrlRepositoryInterface;

/** Lee `apps.base_url` del landlord, una vez por app en cada petición. */
final class LandlordAppBaseUrlRepository implements AppBaseUrlRepositoryInterface
{
    /** @var array<string, string|null> */
    private array $resolved = [];

    public function __construct(private readonly string $landlordConnection) {}

    public function baseUrl(string $appSlug): ?string
    {
        if (array_key_exists($appSlug, $this->resolved)) {
            return $this->resolved[$appSlug];
        }

        $url = trim((string) DB::connection($this->landlordConnection)
            ->table('apps')
            ->where('slug', $appSlug)
            ->value('base_url'));

        return $this->resolved[$appSlug] = $url !== '' ? $url : null;
    }
}
