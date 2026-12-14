<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ThirdPartyAttachment extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'shd_third_party_attachments';

    protected $fillable = [
        'uuid',
        'third_party_id',
        'kind',
        'form_code',
        'category_code',
        'type_code',
        'description',
        'name',
        'url',
        'storage_location',
        'storage_app',
        'size',
        'extension',
        'issued_at',
        'expires_at',
        'is_private',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'size' => 'float',
        'issued_at' => 'date',
        'expires_at' => 'date',
    ];

    public function thirdParty()
    {
        return $this->belongsTo(ThirdParty::class, 'third_party_id');
    }
}
