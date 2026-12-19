<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionHistory extends Model
{
    protected $fillable = [
        'subscription_id',
        'changed_by',
        'change_type',
        'old_package_id',
        'new_package_id',
        'old_router_id',
        'new_router_id',
        'old_price',
        'new_price',
        'old_status',
        'new_status',
        'reason',
        'effective_at',
    ];

    protected function casts(): array
    {
        return [
            'old_price' => 'integer',
            'new_price' => 'integer',
            'effective_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function oldPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'old_package_id');
    }

    public function newPackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'new_package_id');
    }

    public function oldRouter(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'old_router_id');
    }

    public function newRouter(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'new_router_id');
    }
}
