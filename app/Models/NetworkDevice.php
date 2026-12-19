<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class NetworkDevice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'mikrotik_router_id',
        'name',
        'type',
        'ip_address',
        'location',
        'status',
        'last_seen_at',
        'uptime_text',
        'cpu_load',
        'memory_usage',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'cpu_load' => 'integer',
            'memory_usage' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }
}
