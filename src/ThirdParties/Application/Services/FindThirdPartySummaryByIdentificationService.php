<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyRepositoryInterface;

/**
 * Tercero que ya tiene una identificación, resumido para ofrecerlo en el
 * formulario de creación: nombre, estado y tipos. Excluye el tercero que se
 * está editando.
 */
final class FindThirdPartySummaryByIdentificationService
{
    public function __construct(
        private ThirdPartyRepositoryInterface $repository,
        private FindThirdPartyByIdService $find,
    ) {}

    /** @return array{id: int, uuid: string, fullName: string, searchName: string, identificationNumber: string, status: string, typeIds: list<int>, types: list<string>}|null */
    public function execute(string $identificationNumber, ?int $exceptId = null): ?array
    {
        $identificationNumber = trim($identificationNumber);
        if ($identificationNumber === '') {
            return null;
        }

        $entity = $this->repository->findByIdentificationNumber($identificationNumber);
        if ($entity === null || (int) $entity->id() === (int) $exceptId) {
            return null;
        }

        $thirdParty = $this->find->execute((int) $entity->id())?->toArray();
        if ($thirdParty === null) {
            return null;
        }

        return [
            'id' => (int) $thirdParty['id'],
            'uuid' => (string) $thirdParty['uuid'],
            'fullName' => (string) ($thirdParty['fullName'] ?? ''),
            'searchName' => (string) ($thirdParty['searchName'] ?? $thirdParty['fullName'] ?? ''),
            'identificationNumber' => (string) ($thirdParty['identificationNumber'] ?? $identificationNumber),
            'status' => (string) ($thirdParty['status'] ?? ''),
            'typeIds' => array_values(array_map('intval', (array) ($thirdParty['thirdPartyTypesId'] ?? []))),
            'types' => array_values(array_filter(array_map(
                static fn (mixed $type): string => is_array($type) ? (string) ($type['name'] ?? '') : (string) $type,
                (array) ($thirdParty['thirdPartyTypes'] ?? []),
            ))),
        ];
    }
}
