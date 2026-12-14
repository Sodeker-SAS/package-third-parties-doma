<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/**
 * Dirección pública de una app del ecosistema. La usan los adjuntos que otra app
 * guardó en su disco local: el archivo solo está en el servidor de esa app.
 */
interface AppBaseUrlRepositoryInterface
{
    /** `apps.base_url` de la app con ese slug, o null si no existe o no la tiene. */
    public function baseUrl(string $appSlug): ?string;
}
