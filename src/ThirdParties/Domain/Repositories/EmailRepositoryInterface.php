<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Repositories;

/** Maestra de correos (`shd_emails`): un correo existe una sola vez. */
interface EmailRepositoryInterface
{
    /**
     * Devuelve el correo si ya existe (lo activa si estaba inactivo) o lo crea.
     *
     * @return array{id: int, uuid: string, description: string}
     */
    public function findOrCreate(string $description, string $actorUuid): array;

    /**
     * @param  list<int>  $ids
     * @return list<array<string, mixed>> filas en camelCase
     */
    public function byIds(array $ids): array;

    /** Correos que empiezan o contienen `term`, para el autocompletar. @return list<array{id: int, description: string, status: string}> */
    public function search(string $term, int $limit = 10): array;
}
