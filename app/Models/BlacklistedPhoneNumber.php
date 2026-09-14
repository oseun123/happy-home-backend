<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;

class BlacklistedPhoneNumber extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable = [
        'phone_number',
        'attempts',
        'is_blacklisted',
        'reason',
        'blacklisted_at'
    ];

    protected $casts = [
        'is_blacklisted' => 'boolean',
        'blacklisted_at' => 'datetime'
    ];
}
