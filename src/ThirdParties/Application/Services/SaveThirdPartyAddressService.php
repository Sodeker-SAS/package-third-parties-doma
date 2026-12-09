<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\Services;

use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyAddressRepositoryInterface;

/**
 * Guarda la dirección del tercero que manda el componente de dirección: simple
 * (texto libre con la ciudad del tercero) o estructurada (vía, número, mapa).
 */
final class SaveThirdPartyAddressService
{
    public function __construct(private ThirdPartyAddressRepositoryInterface $addresses) {}

    /** @param array<string, mixed>|null $payload */
    public function execute(int $thirdPartyId, ?array $payload, ?int $cityId, string $actorUuid): void
    {
        if (! is_array($payload)) {
            return;
        }

        $structured = ($payload['address_mode'] ?? null) === 'structured'
            || trim((string) ($payload['street'] ?? '')) !== ''
            || trim((string) ($payload['type_of_street'] ?? '')) !== '';
        $float = static fn (mixed $value): ?float => $value === null || $value === '' ? null : (float) $value;
        $hasNumber = ($payload['has_number'] ?? '1') === '0' ? '0' : '1';

        $attributes = $structured ? [
            'city_id' => ($payload['city_id'] ?? null) ?: null,
            'type_of_street' => $payload['type_of_street'] ?? null,
            'street' => $payload['street'] ?? null,
            'has_number' => $hasNumber,
            'number_1' => $hasNumber === '0' ? null : ($payload['number_1'] ?? null),
            'number_2' => $hasNumber === '0' ? null : ($payload['number_2'] ?? null),
            'additional_information' => $payload['additional_information'] ?? null,
            'full_address' => $payload['full_address'] ?? null,
            'latitude' => $float($payload['latitude'] ?? null),
            'longitude' => $float($payload['longitude'] ?? null),
        ] : [
            'city_id' => $cityId,
            'type_of_street' => null,
            'street' => null,
            'has_number' => '1',
            'number_1' => null,
            'number_2' => null,
            'additional_information' => null,
            'full_address' => $payload['full_address'] ?? null,
            'latitude' => null,
            'longitude' => null,
        ];

        $this->addresses->upsert($thirdPartyId, $attributes, $actorUuid);
    }
}
