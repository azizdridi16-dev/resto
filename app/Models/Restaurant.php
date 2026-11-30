<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A partner restaurant of the marketplace (Glovo-style platform).
 * Each restaurant owns its products, orders and staff accounts.
 */
class Restaurant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'description', 'cuisine', 'phone', 'email',
        'address', 'city', 'logo_path', 'cover_path', 'opening_hours',
        'rating', 'delivery_minutes', 'delivery_fee', 'min_order',
        'active', 'is_featured', 'latitude', 'longitude',
    ];

    protected $casts = [
        'rating' => 'float',
        'delivery_minutes' => 'integer',
        'delivery_fee' => 'float',
        'min_order' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
        'active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function availableProducts(): HasMany
    {
        return $this->products()->where('available', true);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Cheapest available dish — used by the marketplace listing card.
     */
    public function startingPrice(): ?float
    {
        $min = $this->availableProducts()->min('price');

        return $min === null ? null : (float) $min;
    }

    public function deliveryLabel(): string
    {
        $fee = (float) $this->delivery_fee;

        return $fee > 0 ? money($fee) : 'Gratuit';
    }
}
