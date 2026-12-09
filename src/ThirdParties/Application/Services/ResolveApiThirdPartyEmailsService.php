<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use InvalidArgumentException;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\SharedCatalogRepositoryInterface;

/**
 * Traduce el arreglo de correos que llega por el API ({ email_type, email }) al
 * formato interno que consume SaveThirdPartyEmailsLinksService ({ emailTypeId,
 * emailValue }). El `email_type` se resuelve contra el catálogo shd_email_types,
 * primero por código y, en su defecto, por descripción.
 *
 * Es el hogar único de esta lógica para no duplicarla entre la creación y la
 * actualización de terceros vía API.
 */
final class ResolveApiThirdPartyEmailsService
{
    public function __construct(
        private readonly SharedCatalogRepositoryInterface $catalogs,
    ) {}

    /**
     * @param  array<int, mixed>  $emails
     * @return array<int, array{emailTypeId: int, emailValue: string}>
     */
    public function toLinks(array $emails): array
    {
        $normalized = [];

        foreach ($emails as $row) {
            if (! is_array($row)) {
                continue;
            }

            $emailValue = trim((string) ($row['email'] ?? ''));
            $emailTypeCode = trim((string) ($row['email_type'] ?? ''));
            if ($emailValue === '' || $emailTypeCode === '') {
                continue;
            }

            $emailTypeId = $this->resolveEmailTypeId($emailTypeCode);
            if ($emailTypeId === null || $emailTypeId <= 0) {
                throw new InvalidArgumentException("Tipo de correo no encontrado: {$emailTypeCode}");
            }

            $normalized[] = [
                'emailTypeId' => $emailTypeId,
                'emailValue' => $emailValue,
            ];
        }

        return $normalized;
    }

    private function resolveEmailTypeId(string $codeOrDescription): ?int
    {
        return $this->catalogs->emailTypeIdByCodeOrDescription($codeOrDescription);
    }
}
