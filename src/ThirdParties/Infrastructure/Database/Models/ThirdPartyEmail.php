<?php

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ThirdPartyEmail extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'shd_third_party_emails';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'uuid',
        'third_party_id',
        'description',
        'email',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [];
}
