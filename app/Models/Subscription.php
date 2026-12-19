<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subscription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'customer_id',
        'package_id',
        'mikrotik_router_id',
        'location_label',
        'pppoe_username',
        'pppoe_password_encrypted',
        'caller_id',
        'price',
        'billing_day',
        'start_date',
        'end_date',
        'status',
        'secret_disabled',
        'suspended_at',
        'terminated_at',
    ];

    protected $hidden = [
        'pppoe_password_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'billing_day' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'secret_disabled' => 'boolean',
            'pppoe_password_encrypted' => 'encrypted',
            'suspended_at' => 'datetime',
            'terminated_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(MikrotikRouter::class, 'mikrotik_router_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(SubscriptionHistory::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function mikrotikActionLogs(): HasMany
    {
        return $this->hasMany(MikrotikActionLog::class);
    }
}
