<?php

namespace Sodeker\ThirdParties\ThirdParties\Infrastructure\Database\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tabla intermedia que relaciona un tercero con sus correos y el tipo de cada uno.
 * Reemplaza a los campos email/billing_email de shd_third_parties y a la tabla
 * shd_third_party_emails.
 */
class ThirdPartyEmailsLink extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $table = 'shd_third_party_emails_links';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'uuid',
        'third_party_id',
        'email_id',
        'email_type_id',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [];
}
