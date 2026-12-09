<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Repositories;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Sodeker\ThirdParties\ThirdParties\Domain\Repositories\ThirdPartyCatalogSnapshotRepositoryInterface;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyCatalogSnapshot;
use Sodeker\ThirdParties\ThirdParties\Domain\ValueObjects\ThirdPartyStatus;

/**
 * Lee los terceros de un lote con sus catálogos en cuatro consultas en total
 * (terceros con su perfil tributario vigente, tipos, regímenes y correos), sin
 * importar cuántos sean.
 */
final class EloquentThirdPartyCatalogSnapshotRepository implements ThirdPartyCatalogSnapshotRepositoryInterface
{
    public function findByIdentificationNumbers(array $identificationNumbers): array
    {
        $numbers = array_values(array_unique(array_filter(
            array_map('strval', $identificationNumbers),
            static fn (string $number): bool => $number !== '',
        )));
        if ($numbers === []) {
            return [];
        }

        $rows = $this->tenant()->table('shd_third_parties as tp')
            ->leftJoin('shd_identification_types as it', 'it.id', '=', 'tp.identification_type_id')
            ->leftJoin('shd_countries as co', 'co.id', '=', 'tp.country_id')
            ->leftJoin('shd_regions as re', 're.id', '=', 'tp.region_id')
            ->leftJoin('shd_cities as ci', 'ci.id', '=', 'tp.city_id')
            ->leftJoin('shd_cities as ic', 'ic.id', '=', 'tp.issuance_city_id')
            // Perfil tributario vigente (DOMA-183): persona, IVA y legislación viven en su versión abierta.
            ->leftJoin('shd_third_party_tax_profiles as tax', function ($join): void {
                $join->on('tax.third_party_id', '=', 'tp.id')
                    ->whereNull('tax.valid_to')
                    ->whereNull('tax.deleted_at');
            })
            ->leftJoin('shd_legislation_types as lt', 'lt.id', '=', 'tax.legislation_type_id')
            ->whereIn('tp.identification_number', $numbers)
            ->whereNull('tp.deleted_at')
            ->get([
                'tp.*',
                'tax.taxpayer_type_id',
                'tax.vat_responsibility',
                'tax.legislation_type_id',
                'it.code as identification_type_code',
                'co.code as country_code',
                're.code as region_code',
                'ci.code as city_code',
                'ic.code as issuance_city_code',
                'lt.code as legislation_type_code',
            ]);

        if ($rows->isEmpty()) {
            return [];
        }

        $ids = $rows->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $types = $this->links('shd_third_party_type_links', 'third_party_type_id', 'shd_third_party_types', $ids);
        $regimes = $this->links('shd_third_party_tax_regimes_links', 'tax_regime_type_id', 'shd_tax_regime_types', $ids);
        $emails = $this->emails($ids);

        $snapshots = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $snapshots[(string) $row->identification_number] = $this->snapshot(
                $row,
                $types[$id] ?? [],
                $regimes[$id] ?? [],
                $emails[$id] ?? [],
            );
        }

        return $snapshots;
    }

    /**
     * @param  list<array{id: int, code: string}>  $types
     * @param  list<array{id: int, code: string}>  $regimes
     * @param  list<array{emailId: int, emailTypeId: int, emailTypeCode: string, emailValue: string}>  $emails
     */
    private function snapshot(object $row, array $types, array $regimes, array $emails): ThirdPartyCatalogSnapshot
    {
        $text = static fn (string $column): ?string => $row->{$column} !== null ? (string) $row->{$column} : null;
        $id = static fn (string $column): ?int => $row->{$column} !== null ? (int) $row->{$column} : null;

        $common = [
            'first_name' => $text('first_name'),
            'other_names' => $text('other_names'),
            'first_last_name' => $text('first_last_name'),
            'second_last_name' => $text('second_last_name'),
            'company_name' => $text('company_name'),
            'address' => $text('address'),
            'phone_code' => $text('phone_code'),
            'phone_number' => $text('phone_number'),
            'contact_phone_code' => $text('contact_phone_code'),
            'contact_phone_number' => $text('contact_phone_number'),
            'vat_responsibility' => $text('vat_responsibility'),
        ];

        $catalog = $common + [
            'identification_type' => $text('identification_type_code'),
            'identification_number' => $text('identification_number'),
            'dv' => $text('dv'),
            'country' => $text('country_code'),
            'region' => $text('region_code'),
            'city' => $text('city_code'),
            'issuance_city' => $text('issuance_city_code'),
            'legislation_type' => $text('legislation_type_code'),
            'third_party_types' => array_column($types, 'code'),
            'tax_regime_types' => array_column($regimes, 'code'),
            'emails' => array_map(
                static fn (array $email): array => ['email_type' => $email['emailTypeCode'], 'email' => $email['emailValue']],
                $emails,
            ),
        ];

        $resolved = $common + [
            'identification_type_id' => $id('identification_type_id'),
            'identification_number' => $text('identification_number'),
            'dv' => $text('dv'),
            'country_id' => $id('country_id'),
            'region_id' => $id('region_id'),
            'city_id' => $id('city_id'),
            'issuance_city_id' => $id('issuance_city_id'),
            'legislation_type_id' => $id('legislation_type_id'),
            'taxpayer_type_id' => $id('taxpayer_type_id'),
            'third_party_types' => array_column($types, 'id'),
            'tax_regime_type_id' => array_column($regimes, 'id'),
            'emails' => array_map(
                static fn (array $email): array => [
                    'emailId' => $email['emailId'],
                    'emailTypeId' => $email['emailTypeId'],
                    'emailValue' => $email['emailValue'],
                ],
                $emails,
            ),
            'full_name' => $text('full_name'),
            'search_name' => $text('search_name'),
        ];

        return new ThirdPartyCatalogSnapshot(
            id: (int) $row->id,
            uuid: trim((string) $row->uuid),
            identificationNumber: (string) $row->identification_number,
            active: trim((string) $row->status) !== ThirdPartyStatus::Inactive->value,
            catalog: $catalog,
            resolved: $resolved,
        );
    }

    /**
     * Tipos o regímenes vigentes de cada tercero, con su id y su código.
     *
     * @param  list<int>  $thirdPartyIds
     * @return array<int, list<array{id: int, code: string}>> tercero => vínculos
     */
    private function links(string $linkTable, string $linkColumn, string $catalogTable, array $thirdPartyIds): array
    {
        $rows = $this->tenant()->table("{$linkTable} as l")
            ->join("{$catalogTable} as c", 'c.id', '=', "l.{$linkColumn}")
            ->whereIn('l.third_party_id', $thirdPartyIds)
            ->whereNull('l.deleted_at')
            ->whereNull('c.deleted_at')
            ->when($linkTable === 'shd_third_party_tax_regimes_links', function ($query): void {
                // Responsabilidades vigentes hoy (DOMA-183: tienen vigencia).
                $today = date('Y-m-d');
                $query->where(fn ($q) => $q->whereNull('l.valid_from')->orWhere('l.valid_from', '<=', $today))
                    ->where(fn ($q) => $q->whereNull('l.valid_to')->orWhere('l.valid_to', '>=', $today));
            })
            ->orderBy('c.id')
            ->get(['l.third_party_id', 'c.id', 'c.code']);

        $links = [];
        foreach ($rows as $row) {
            $links[(int) $row->third_party_id][(int) $row->id] = ['id' => (int) $row->id, 'code' => trim((string) $row->code)];
        }

        return array_map('array_values', $links);
    }

    /**
     * Correos vigentes de cada tercero con su tipo.
     *
     * @param  list<int>  $thirdPartyIds
     * @return array<int, list<array{emailId: int, emailTypeId: int, emailTypeCode: string, emailValue: string}>>
     */
    private function emails(array $thirdPartyIds): array
    {
        $rows = $this->tenant()->table('shd_third_party_emails_links as l')
            ->join('shd_emails as e', 'e.id', '=', 'l.email_id')
            ->join('shd_email_types as t', 't.id', '=', 'l.email_type_id')
            ->whereIn('l.third_party_id', $thirdPartyIds)
            ->whereNull('l.deleted_at')
            ->whereNull('e.deleted_at')
            ->whereNull('t.deleted_at')
            ->orderBy('l.id')
            ->get(['l.third_party_id', 'e.id as email_id', 'e.description as email', 't.id as email_type_id', 't.code as email_type_code']);

        $emails = [];
        foreach ($rows as $row) {
            $emails[(int) $row->third_party_id][] = [
                'emailId' => (int) $row->email_id,
                'emailTypeId' => (int) $row->email_type_id,
                'emailTypeCode' => trim((string) $row->email_type_code),
                'emailValue' => (string) $row->email,
            ];
        }

        return $emails;
    }

    private function tenant(): ConnectionInterface
    {
        return DB::connection((string) config('doma-third-parties.connections.tenant', 'tenant'));
    }
}
