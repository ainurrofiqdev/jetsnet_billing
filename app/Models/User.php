<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'username',
        'email',
        'phone',
        'status',
        'password',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @var array<int, string>|null */
    protected ?array $cachedRoleSlugs = null;

    /** @var array<int, string>|null */
    protected ?array $cachedPermissionSlugs = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function collectorProfile(): HasOne
    {
        return $this->hasOne(CollectorProfile::class);
    }

    public function collectionTasks(): HasMany
    {
        return $this->hasMany(CollectionTask::class, 'collector_user_id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_technician_id');
    }

    public function createdTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'created_by');
    }

    public function collectedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'collected_by');
    }

    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'verified_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function roleSlugs(): array
    {
        if ($this->cachedRoleSlugs === null) {
            $this->loadMissing('roles');
            $this->cachedRoleSlugs = $this->roles->pluck('slug')->values()->all();
        }

        return $this->cachedRoleSlugs;
    }

    public function hasRole(string|array $roles): bool
    {
        $targets = (array) $roles;
        $this->loadMissing('roles');

        return $this->roles->contains(function (Role $role) use ($targets) {
            return in_array($role->slug, $targets, true) || in_array($role->name, $targets, true);
        });
    }

    public function allPermissions(): Collection
    {
        $this->loadMissing('roles.permissions');

        return $this->roles
            ->pluck('permissions')
            ->flatten()
            ->unique('slug')
            ->values();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->hasRole('admin')) {
            return true;
        }

        if ($this->cachedPermissionSlugs === null) {
            $this->cachedPermissionSlugs = $this->allPermissions()->pluck('slug')->values()->all();
        }

        return in_array($permissionSlug, $this->cachedPermissionSlugs, true);
    }
}
