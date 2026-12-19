<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MikrotikRouter extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'model',
        'host',
        'api_port',
        'username',
        'password_encrypted',
        'ros_version',
        'location',
        'status',
        'ppp_users_count',
        'active_sessions_count',
        'cpu_load',
        'memory_usage',
        'temperature',
        'uptime_text',
        'rx_mbps',
        'tx_mbps',
        'last_synced_at',
        'notes',
    ];

    protected $hidden = [
        'password_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'api_port' => 'integer',
            'ppp_users_count' => 'integer',
            'active_sessions_count' => 'integer',
            'cpu_load' => 'integer',
            'memory_usage' => 'integer',
            'rx_mbps' => 'integer',
            'tx_mbps' => 'integer',
            'password_encrypted' => 'encrypted',
            'last_synced_at' => 'datetime',
        ];
    }

    public function pppProfiles(): HasMany
    {
        return $this->hasMany(MikrotikPppProfile::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function networkDevices(): HasMany
    {
        return $this->hasMany(NetworkDevice::class);
    }

    public function actionLogs(): HasMany
    {
        return $this->hasMany(MikrotikActionLog::class);
    }
}
