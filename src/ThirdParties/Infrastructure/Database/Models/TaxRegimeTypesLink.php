<?php

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaxRegimeTypesLink extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'shd_third_party_tax_regimes_links';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'uuid',
        'third_party_id',
        'tax_regime_type_id',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [];
}
