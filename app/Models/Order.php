<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = [
        'received' => 'Reçue',
        'confirmed' => 'Confirmée',
        'preparing' => 'En préparation',
        'ready' => 'Prête',
        'delivering' => 'En livraison',
        'done' => 'Terminée',
        'cancelled' => 'Annulée',
    ];

    public const STATUS_COLORS = [
        'received' => 'secondary',
        'confirmed' => 'info',
        'preparing' => 'primary',
        'ready' => 'warning',
        'delivering' => 'success',
        'done' => 'dark',
        'cancelled' => 'danger',
    ];

    protected $fillable = [
        'reference', 'restaurant_id', 'courier_id', 'customer_name', 'phone', 'email',
        'fulfillment_type', 'address', 'delivery_zone_id', 'slot', 'note',
        'subtotal', 'delivery_fee', 'total', 'status',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'delivery_fee' => 'float',
        'total' => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest();
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'secondary';
    }

    public function isPickup(): bool
    {
        return $this->fulfillment_type === 'pickup';
    }

    public function fulfillmentLabel(): string
    {
        return $this->isPickup() ? 'Retrait sur place' : 'Livraison';
    }

    /**
     * Generate a unique human-readable reference, e.g. CMD-2F4K9Q.
     */
    public static function generateReference(string $prefix = 'CMD'): string
    {
        do {
            $reference = $prefix . '-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
