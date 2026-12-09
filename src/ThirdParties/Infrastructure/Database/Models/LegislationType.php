<?php

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LegislationType extends Model // Definir qué campos se van a mostrar en el listado del index
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'shd_legislation_types';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'uuid',
        'code',
        'description',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [];
}
