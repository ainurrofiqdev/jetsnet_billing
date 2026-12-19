<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionTask extends Model
{
    protected $fillable = [
        'code',
        'invoice_id',
        'customer_id',
        'collector_user_id',
        'area',
        'status',
        'visit_note',
        'promised_at',
        'visited_at',
    ];

    protected function casts(): array
    {
        return [
            'promised_at' => 'date',
            'visited_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_user_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CollectionTaskLog::class);
    }
}
