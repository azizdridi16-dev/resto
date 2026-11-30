<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Session-based cart. All amounts are always recomputed from the database
 * (cahier des charges §5.2 — never trust prices sent by the browser).
 */
class CartService
{
    protected const SESSION_KEY = 'cart';

    protected function items(): array
    {
        return session(self::SESSION_KEY, []);
    }

    protected function save(array $items): void
    {
        session([self::SESSION_KEY => $items]);
    }

    public function add(int $productId, int $quantity = 1): void
    {
        $items = $this->items();

        $current = $items[$productId] ?? 0;
        $items[$productId] = min(99, max(1, $current + max(1, $quantity)));

        $this->save($items);
    }

    public function update(int $productId, int $quantity): void
    {
        $items = $this->items();

        if ($quantity <= 0) {
            unset($items[$productId]);
        } else {
            $items[$productId] = min(99, $quantity);
        }

        $this->save($items);
    }

    public function remove(int $productId): void
    {
        $items = $this->items();
        unset($items[$productId]);
        $this->save($items);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /**
     * Marketplace rule (Glovo-style): a cart belongs to exactly one
     * restaurant. Returns null when the cart is empty or only holds
     * platform-level products.
     */
    public function restaurantId(): ?int
    {
        $ids = array_keys($this->items());

        if (empty($ids)) {
            return null;
        }

        $id = Product::whereIn('id', $ids)
            ->whereNotNull('restaurant_id')
            ->value('restaurant_id');

        return $id === null ? null : (int) $id;
    }

    public function restaurant(): ?\App\Models\Restaurant
    {
        $id = $this->restaurantId();

        return $id ? \App\Models\Restaurant::find($id) : null;
    }

    /**
     * True when the cart already contains another restaurant's dishes and
     * $product belongs to a different one (mixing them is not allowed).
     */
    public function conflictsWith(Product $product): bool
    {
        $cartRestaurant = $this->restaurantId();

        if ($cartRestaurant === null || $product->restaurant_id === null) {
            return false;
        }

        return $cartRestaurant !== (int) $product->restaurant_id;
    }

    public function count(): int
    {
        return array_sum($this->items());
    }

    /**
     * Cart lines joined with fresh product data.
     * Unavailable / deleted products are kept visible but flagged and
     * excluded from the total so the customer understands what happened.
     *
     * @return Collection<int, array{product: Product, quantity: int, line_total: float, valid: bool}>
     */
    public function lines(): Collection
    {
        $items = $this->items();

        if (empty($items)) {
            return collect();
        }

        $products = Product::with('category')
            ->whereIn('id', array_keys($items))
            ->get()
            ->keyBy('id');

        $lines = collect();

        foreach ($items as $productId => $quantity) {
            $product = $products->get($productId);

            if (!$product) {
                // Product was deleted since it was added.
                continue;
            }

            $valid = (bool) $product->available;

            $lines->push([
                'product' => $product,
                'quantity' => $quantity,
                'line_total' => $valid ? round($product->price * $quantity, 2) : 0.0,
                'valid' => $valid,
            ]);
        }

        return $lines;
    }

    /**
     * Subtotal of valid lines only (server-computed).
     */
    public function subtotal(): float
    {
        return round($this->lines()->where('valid', true)->sum('line_total'), 2);
    }

    /**
     * Lines that cannot be ordered right now (for checkout blocking / messaging).
     */
    public function invalidLines(): Collection
    {
        return $this->lines()->where('valid', false);
    }
}
