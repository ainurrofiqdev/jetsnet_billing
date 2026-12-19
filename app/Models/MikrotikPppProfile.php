<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikPppProfile extends Model
{
    protected $fillable = [
        'mikrotik_router_id',
        'code',
        'name',
        'local_address',
        'remote_address',
        'rate_limit',
        'is_isolir_profile',
        'address_list',
        'redirect_url',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_isolir_profile' => 'boolean',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
