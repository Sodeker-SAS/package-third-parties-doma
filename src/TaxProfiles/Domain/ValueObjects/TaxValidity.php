<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\TaxProfiles\Domain\ValueObjects;

use Sodeker\ThirdParties\TaxProfiles\Domain\Exceptions\InvalidTaxProfileException;

/**
 * Vigencia de un dato tributario: desde (opcional = desde siempre) y hasta
 * (opcional = vigente). Las dos fechas son inclusivas.
 */
final readonly class TaxValidity
{
    public function __construct(
        public ?\DateTimeImmutable $from,
        public ?\DateTimeImmutable $to,
    ) {
        if ($from !== null && $to !== null && $to < $from) {
            throw new InvalidTaxProfileException('La fecha final de una vigencia no puede ser anterior a la inicial.');
        }
    }

    public static function fromStrings(?string $from, ?string $to): self
    {
        return new self(self::date($from), self::date($to));
    }

    public static function date(?string $value): ?\DateTimeImmutable
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', substr(trim($value), 0, 10));
        if (! $date) {
            throw new InvalidTaxProfileException("Fecha inválida: {$value}.");
        }

        return $date;
    }

    public function contains(\DateTimeImmutable $date): bool
    {
        $day = $date->setTime(0, 0);

        return ($this->from === null || $this->from <= $day) && ($this->to === null || $this->to >= $day);
    }

    public function overlaps(self $other): bool
    {
        $startsBeforeOtherEnds = $this->from === null || $other->to === null || $this->from <= $other->to;
        $endsAfterOtherStarts = $this->to === null || $other->from === null || $this->to >= $other->from;

        return $startsBeforeOtherEnds && $endsAfterOtherStarts;
    }

    public function isOpen(): bool
    {
        return $this->to === null;
    }

    public function equals(self $other): bool
    {
        return $this->from?->format('Y-m-d') === $other->from?->format('Y-m-d')
            && $this->to?->format('Y-m-d') === $other->to?->format('Y-m-d');
    }

    public function closedOn(\DateTimeImmutable $to): self
    {
        return new self($this->from, $to);
    }

    /** @return array{validFrom: ?string, validTo: ?string} */
    public function toArray(): array
    {
        return ['validFrom' => $this->from?->format('Y-m-d'), 'validTo' => $this->to?->format('Y-m-d')];
    }
}
