<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use OwenIt\Auditing\Auditable;

class Setting extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable = ['key', 'value'];

    protected $casts = [
        'value' => 'array', // Ensures values are stored as JSON but accessed as arrays
    ];
}
