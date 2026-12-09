<?php

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ThirdPartyTypesLink extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'shd_third_party_type_links';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'uuid',
        'third_party_id',
        'third_party_type_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [];
}
