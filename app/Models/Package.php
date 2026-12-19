<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'download_mbps',
        'upload_mbps',
        'price',
        'mikrotik_profile_name',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'download_mbps' => 'integer',
            'upload_mbps' => 'integer',
            'price' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
