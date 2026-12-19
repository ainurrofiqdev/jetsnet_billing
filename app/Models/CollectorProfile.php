<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'area',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collectionTasks(): HasMany
    {
        return $this->hasMany(CollectionTask::class, 'collector_user_id', 'user_id');
    }
}
