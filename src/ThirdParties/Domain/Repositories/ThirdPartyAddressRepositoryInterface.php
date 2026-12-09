<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/** Dirección del tercero en `shd_addresses` (simple o estructurada con mapa). */
interface ThirdPartyAddressRepositoryInterface
{
    /** @return array<string, mixed>|null payload del componente de dirección */
    public function findPayload(int $thirdPartyId): ?array;

    /** @param array<string, mixed> $attributes */
    public function upsert(int $thirdPartyId, array $attributes, string $actorUuid): void;

    /** Retira (borrado lógico) la dirección del tercero al eliminarlo. */
    public function softDelete(int $thirdPartyId): void;
}
