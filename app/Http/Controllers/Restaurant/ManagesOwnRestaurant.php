<?php

namespace App\Http\Controllers\Restaurant;

/**
 * Every read/write in the partner back-office goes through this scope:
 * a restaurant manager only ever touches rows carrying his own id.
 */
trait ManagesOwnRestaurant
{
    protected function restaurant(): ?\App\Models\Restaurant
    {
        return auth()->user()?->restaurant;
    }

    protected function restaurantId(): int
    {
        return (int) auth()->user()->restaurant_id;
    }

    /**
     * Route-model-binding guard: a partner can never touch foreign rows,
     * even by guessing ids (403 instead of leaking another tenant's data).
     */
    protected function denyUnlessOwned($model, string $label = 'cette ressource'): void
    {
        if ((int) $model->restaurant_id !== $this->restaurantId()) {
            abort(403, "Vous n'avez pas accès à {$label} : elle appartient à un autre restaurant.");
        }
    }
}
