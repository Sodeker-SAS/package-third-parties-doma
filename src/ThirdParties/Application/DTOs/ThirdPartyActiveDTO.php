<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

use Sodeker\ThirdParties\ThirdParties\Domain\Entities\ThirdParty;

final class ThirdPartyActiveDTO
{
    public function __construct(
        public ?int $id,
        public string $uuid,
        public string $identification_number,
        public string $full_name,
        public string $labelDescription,
    ) {}

    public static function fromDomain(ThirdParty $t): self
    {
        // El número de identificación es opcional (depende de la configuración de
        // los tipos de tercero): aquí solo se arma la etiqueta para listados.
        $identificationNumber = (string) ($t->identificationNumber() ?? '');
        $fullName = (string) ($t->fullName() ?? '');

        return new self(
            id: $t->id(),
            uuid: $t->uuid(),
            identification_number: $identificationNumber,
            full_name: $fullName,
            labelDescription: self::buildFullName($identificationNumber, $fullName),
        );
    }

    /**
     * Crea un DTO desde un array (para listados que devuelven arrays en lugar de entidades).
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (int) $data['id'] : null,
            uuid: (string) ($data['uuid'] ?? ''),
            identification_number: (string) ($data['identification_number'] ?? ''),
            full_name: (string) ($data['full_name'] ?? ''),
            labelDescription: self::buildFullName(
                (string) ($data['identification_number'] ?? ''),
                (string) ($data['full_name'] ?? ''),
            ),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'identification_number' => $this->identification_number,
            'full_name' => $this->full_name,
            'labelDescription' => self::buildFullName($this->identification_number, $this->full_name),
        ];
    }

    private static function buildFullName(string $identification_number, string $full_name): string
    {
        // Sin número de identificación no se pinta el separador huérfano.
        $parts = array_filter([trim($identification_number), trim($full_name)], fn ($v) => $v !== '');

        return implode(' - ', $parts);
    }
}
