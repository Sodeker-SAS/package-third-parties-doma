<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Domain\Services;

/**
 * Qué cambia entre el tercero guardado y el que se quiere guardar, campo por
 * campo, con los datos ya resueltos a ids (la forma de
 * PrepareThirdPartyFromCatalogService).
 *
 * Reglas de la actualización por API:
 *  - Texto: sin distinguir mayúsculas ni espacios repetidos; "JUAN" y " juan "
 *    son el mismo nombre y no se reescriben.
 *  - Vacío, null y texto en blanco son lo mismo, y el id 0 es vacío.
 *  - Regímenes: se comparan como conjunto y se reemplazan.
 *  - Tipos de tercero y correos: solo se agregan. Lo que el tercero ya tiene
 *    nunca sale como cambio aunque no venga en lo deseado.
 */
final class ThirdPartyUpdateChanges
{
    public const TEXT_FIELDS = [
        'first_name',
        'other_names',
        'first_last_name',
        'second_last_name',
        'company_name',
        'address',
        'phone_code',
        'phone_number',
        'contact_phone_code',
        'contact_phone_number',
    ];

    public const ID_FIELDS = [
        'country_id',
        'region_id',
        'city_id',
        'issuance_city_id',
        'legislation_type_id',
    ];

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $desired
     * @param  list<string>  $fields  campos a comparar
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function between(array $current, array $desired, array $fields): array
    {
        $changes = [];

        foreach ($fields as $field) {
            $change = self::change($field, $current[$field] ?? null, $desired[$field] ?? null);
            if ($change !== null) {
                $changes[$field] = $change;
            }
        }

        return $changes;
    }

    /** @return array{old: mixed, new: mixed}|null */
    private static function change(string $field, mixed $old, mixed $new): ?array
    {
        if (in_array($field, self::TEXT_FIELDS, true)) {
            $old = self::text($old);
            $new = self::text($new);

            return self::comparableText($old) === self::comparableText($new) ? null : ['old' => $old, 'new' => $new];
        }

        if (in_array($field, self::ID_FIELDS, true)) {
            $old = self::id($old);
            $new = self::id($new);

            return $old === $new ? null : ['old' => $old, 'new' => $new];
        }

        return match ($field) {
            'vat_responsibility' => self::valueChange(self::text($old), self::text($new)),
            'tax_regime_type_id' => self::valueChange(self::ids($old), self::ids($new)),
            'third_party_types' => self::added(self::ids($old), self::ids($new)),
            'emails' => self::addedEmails(self::emails($old), self::emails($new)),
            default => null,
        };
    }

    /** @return array{old: mixed, new: mixed}|null */
    private static function valueChange(mixed $old, mixed $new): ?array
    {
        return $old === $new ? null : ['old' => $old, 'new' => $new];
    }

    /**
     * @param  list<int>  $old
     * @param  list<int>  $new
     * @return array{old: list<int>, new: list<int>}|null
     */
    private static function added(array $old, array $new): ?array
    {
        $added = array_diff($new, $old);
        if ($added === []) {
            return null;
        }

        $union = array_values(array_unique([...$old, ...$added]));
        sort($union);

        return ['old' => $old, 'new' => $union];
    }

    /**
     * @param  list<array{emailTypeId: int, emailValue: string}>  $old
     * @param  list<array{emailTypeId: int, emailValue: string}>  $new
     * @return array{old: list<array{emailTypeId: int, emailValue: string}>, new: list<array{emailTypeId: int, emailValue: string}>}|null
     */
    private static function addedEmails(array $old, array $new): ?array
    {
        $known = [];
        foreach ($old as $email) {
            $known[self::emailKey($email)] = true;
        }

        $union = $old;
        foreach ($new as $email) {
            $key = self::emailKey($email);
            if (! isset($known[$key])) {
                $known[$key] = true;
                $union[] = $email;
            }
        }

        return count($union) === count($old) ? null : ['old' => $old, 'new' => $union];
    }

    private static function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $value));

        return $text === '' ? null : $text;
    }

    private static function comparableText(?string $text): ?string
    {
        return $text === null ? null : mb_strtolower($text);
    }

    private static function id(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /** @return list<int> */
    private static function ids(mixed $values): array
    {
        $ids = [];
        foreach (is_array($values) ? $values : [] as $value) {
            $id = self::id($value);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }
        sort($ids);

        return array_values($ids);
    }

    /** @return list<array{emailTypeId: int, emailValue: string}> */
    private static function emails(mixed $rows): array
    {
        $emails = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $typeId = self::id($row['emailTypeId'] ?? null);
            $value = self::text($row['emailValue'] ?? null);
            if ($typeId !== null && $value !== null) {
                $emails[] = ['emailTypeId' => $typeId, 'emailValue' => $value];
            }
        }

        return $emails;
    }

    /** @param  array{emailTypeId: int, emailValue: string}  $email */
    private static function emailKey(array $email): string
    {
        return $email['emailTypeId'].'|'.mb_strtolower($email['emailValue']);
    }
}
