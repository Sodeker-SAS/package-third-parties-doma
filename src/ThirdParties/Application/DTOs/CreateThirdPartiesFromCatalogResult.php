<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Application\DTOs;

final class CreateThirdPartiesFromCatalogResult
{
    /**
     * @param  list<ThirdPartyBatchItemResult>  $items  en el mismo orden del lote recibido
     */
    public function __construct(
        public readonly array $items,
    ) {}

    public function hasInvalid(): bool
    {
        foreach ($this->items as $item) {
            if ($item->isInvalid()) {
                return true;
            }
        }

        return false;
    }

    public function count(string $status): int
    {
        return count(array_filter($this->items, static fn (ThirdPartyBatchItemResult $i): bool => $i->status === $status));
    }

    /**
     * Errores de todos los terceros, con su ref delante, en el orden del lote.
     *
     * @return list<string>
     */
    public function errors(): array
    {
        $errors = [];
        foreach ($this->items as $item) {
            foreach ($item->errors as $error) {
                $errors[] = "[{$item->ref}] {$error}";
            }
        }

        return $errors;
    }

    /** @return list<array<string, mixed>> */
    public function toArray(): array
    {
        return array_map(static fn (ThirdPartyBatchItemResult $i): array => $i->toArray(), $this->items);
    }
}
