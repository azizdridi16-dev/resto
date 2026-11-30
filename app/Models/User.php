<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'restaurant_id',
        'active', 'avatar_path', 'available', 'latitude', 'longitude', 'last_seen_at', 'location_updated_at',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'active' => 'boolean',
        'available' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'last_seen_at' => 'datetime',
        'location_updated_at' => 'datetime',
    ];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    /**
     * Partner restaurant manager: owns one restaurant's back-office.
     */
    public function isRestaurant(): bool
    {
        return $this->role === 'restaurant';
    }

    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'courier_id');
    }

    /**
     * Staff can do everything except managing internal accounts and the audit log.
     * Restaurant accounts never enter the platform back-office: they use
     * their own /espace-restaurant area instead.
     */
    public function canManage(string $module): bool
    {
        if ($this->isRestaurant() || $this->isDriver()) {
            return false;
        }

        $adminOnly = ['users', 'settings', 'audit', 'restaurants'];

        if (in_array($module, $adminOnly, true)) {
            return $this->isAdmin();
        }

        return $this->isAdmin() || $this->isStaff();
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
