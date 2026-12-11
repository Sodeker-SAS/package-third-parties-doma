<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Illuminate\Support\Facades\Log;
use Sodeker\Attachments\Contracts\AttachmentStoragePort;
use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdPartyAttachment;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\AppBaseUrlRepositoryInterface;
use Throwable;

/**
 * Dirección para ver un adjunto del tercero, armada al momento y nunca guardada.
 *
 * - Sin ubicación: es un adjunto anterior y `url` ya es su dirección pública.
 * - Con ubicación: la arma `sodeker/laravel-attachments` desde donde quedó el
 *   archivo (disco local, bucket o el destino de la empresa).
 * - Si lo guardó otra app en su disco local público, el archivo está en el
 *   servidor de esa app: la dirección es la de su `/storage`.
 */
final class ResolveThirdPartyAttachmentUrlService
{
    private const PUBLIC_LOCAL_DISK = 'local:public';

    public function __construct(
        private readonly AttachmentStoragePort $storage,
        private readonly AppBaseUrlRepositoryInterface $apps,
        private readonly string $currentApp,
    ) {}

    public function execute(ThirdPartyAttachment $attachment): ?string
    {
        $location = trim((string) $attachment->storageLocation());
        $key = trim($attachment->url());

        if ($key === '') {
            return null;
        }

        if ($location === '') {
            return $key;
        }

        $url = $this->storageUrl($attachment, $location, $key);
        if ($url !== null) {
            return $url;
        }

        $writer = $attachment->storageApp();
        if ($writer === null || $writer === $this->currentApp || $location !== self::PUBLIC_LOCAL_DISK) {
            return null;
        }

        $baseUrl = $this->apps->baseUrl($writer);

        return $baseUrl === null ? null : rtrim($baseUrl, '/').'/storage/'.ltrim($key, '/');
    }

    private function storageUrl(ThirdPartyAttachment $attachment, string $location, string $key): ?string
    {
        try {
            return $this->storage->url($location, $key);
        } catch (Throwable $e) {
            Log::warning('third_party_attachments.url_failed', [
                'attachment' => $attachment->uuid(),
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
