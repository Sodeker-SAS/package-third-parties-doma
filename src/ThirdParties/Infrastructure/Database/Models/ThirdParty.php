<?php

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tabla final third_parties (tras migraciones): sin third_party_type_id ni tax_regime_type_id;
 * tipos de tercero vía third_party_types_links; regímenes vía third_party_tax_regimes_links;
 * + country_id, region_id, issuance_city_id, full_name, change_history. Persona, IVA y legislación
 * viven en el perfil tributario (shd_third_party_tax_profiles, DOMA-183).
 */
class ThirdParty extends Model // Definir qué campos se van a mostrar en el listado del index
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'shd_third_parties';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'uuid',
        'identification_type_id',
        'country_id',
        'region_id',
        'city_id',
        'issuance_city_id',
        'identification_number',
        'dv',
        'first_name',
        'other_names',
        'first_last_name',
        'second_last_name',
        'full_name',
        'company_name',
        'search_name',
        'address',
        'phone_code',
        'phone_number',
        'contact_phone_code',
        'contact_phone_number',
        'status',
        'creation_source',
        'change_history',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'change_history' => 'json',
    ];

    public function taxRegimeTypesLinks(): HasMany
    {
        return $this->hasMany(TaxRegimeTypesLink::class, 'third_party_id');
    }

    public function thirdPartyTypesLinks(): HasMany
    {
        return $this->hasMany(ThirdPartyTypesLink::class, 'third_party_id');
    }
}
