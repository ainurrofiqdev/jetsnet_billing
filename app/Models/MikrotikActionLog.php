<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikActionLog extends Model
{
    protected $fillable = [
        'mikrotik_router_id',
        'subscription_id',
        'actor_id',
        'action',
        'target_username',
        'status',
        'request_payload',
        'response_message',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
