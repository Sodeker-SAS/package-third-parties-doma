<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Employees\Domain\Entities;

use Sodeker\ThirdParties\Employees\Domain\Exceptions\InvalidEmployeeExtensionException;
use Sodeker\ThirdParties\Employees\Domain\ValueObjects\Kinship;

/** Familiar del empleado, con su condición de beneficiario de EPS y caja. */
final class FamilyMember
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $uuid,
        public readonly int $employeeId,
        private string $identification,
        private string $fullName,
        private Kinship $kinship,
        private ?int $genderId,
        private ?string $phone,
        private ?string $birthDate,
        private bool $isEpsBeneficiary,
        private bool $isCcfBeneficiary,
    ) {
        if (trim($identification) === '' || trim($fullName) === '') {
            throw new InvalidEmployeeExtensionException('Cada familiar necesita identificación y nombre.');
        }
    }

    public function change(string $identification, string $fullName, Kinship $kinship, ?int $genderId, ?string $phone, ?string $birthDate, bool $isEpsBeneficiary, bool $isCcfBeneficiary): void
    {
        if (trim($identification) === '' || trim($fullName) === '') {
            throw new InvalidEmployeeExtensionException('Cada familiar necesita identificación y nombre.');
        }
        $this->identification = $identification;
        $this->fullName = $fullName;
        $this->kinship = $kinship;
        $this->genderId = $genderId;
        $this->phone = $phone;
        $this->birthDate = $birthDate;
        $this->isEpsBeneficiary = $isEpsBeneficiary;
        $this->isCcfBeneficiary = $isCcfBeneficiary;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'identification' => $this->identification,
            'fullName' => $this->fullName,
            'kinship' => $this->kinship->value,
            'genderId' => $this->genderId,
            'phone' => $this->phone,
            'birthDate' => $this->birthDate,
            'isEpsBeneficiary' => $this->isEpsBeneficiary,
            'isCcfBeneficiary' => $this->isCcfBeneficiary,
        ];
    }

    public function kinship(): Kinship
    {
        return $this->kinship;
    }
}
