<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;

class Superadmin extends Authenticatable implements AuditableContract
{
    use HasApiTokens, Notifiable, Auditable;

    protected $table = 'superadmins';

    protected $fillable = [
        'email',
        'password',
        'reset_token',
        'reset_expires_at'
    ];

    protected $hidden = ['password'];

    protected $auditExclude = [
        'password',
        'reset_token',
    ];
}
