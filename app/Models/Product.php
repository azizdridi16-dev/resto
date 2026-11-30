<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;
    protected $fillable = [
        'category_id', 'restaurant_id', 'name', 'slug', 'description', 'price',
        'image_path', 'available', 'is_featured', 'tags',
        'rating', 'orders_count',
    ];

    protected $casts = [
        'price' => 'float',
        'available' => 'boolean',
        'is_featured' => 'boolean',
        'tags' => 'array',
        'rating' => 'float',
        'orders_count' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Partner restaurant that owns this offer (null = platform product).
     */
    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Does the product carry the given tag (e.g. "vegetarian", "spicy")?
     */
    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags ?? [], true);
    }

    /**
     * Attributes used by the chatbot recommender, with French labels.
     */
    public function attributeLabels(): array
    {
        $labels = [
            'vegetarian' => 'végétarien',
            'vegan' => 'végétalien',
            'spicy' => 'piquant',
            'gluten_free' => 'sans gluten',
            'seafood' => 'fruits de mer',
            'meat' => 'viande',
            'fish' => 'poisson',
            'sweet' => 'sucré',
            'kids' => 'adapté aux enfants',
            'healthy' => 'léger / sain',
            'fast' => 'préparation rapide',
            'signature' => 'plat signature',
        ];

        $result = [];
        foreach ($this->tags ?? [] as $tag) {
            if (isset($labels[$tag])) {
                $result[] = $labels[$tag];
            }
        }

        return $result;
    }
}
