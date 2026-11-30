<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Driver\DashboardController as DriverDashboard;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Restaurant as Partner;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/apropos', [HomeController::class, 'about'])->name('about');
Route::get('/carte', [MenuController::class, 'index'])->name('menu');
Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

/*
|--------------------------------------------------------------------------
| Marketplace — one page for every visitor (Glovo-style directory)
|--------------------------------------------------------------------------
*/

Route::get('/restaurants', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/restaurant/{slug}', [MarketplaceController::class, 'show'])->name('marketplace.show');

/*
|--------------------------------------------------------------------------
| Cart (session-based)
|--------------------------------------------------------------------------
*/

Route::get('/panier', [CartController::class, 'index'])->name('cart');
Route::post('/panier/ajouter', [CartController::class, 'add'])->name('cart.add');
Route::post('/panier/maj', [CartController::class, 'update'])->name('cart.update');
Route::post('/panier/supprimer', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/panier/vider', [CartController::class, 'clear'])->name('cart.clear');

/*
|--------------------------------------------------------------------------
| Orders
|--------------------------------------------------------------------------
*/

// The checkout form lives inside /panier (single smooth step).
Route::get('/commander', function () {
    return redirect()->route('cart');
})->name('checkout');
Route::post('/commander', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/commande/{reference}', [OrderController::class, 'show'])->name('order.show');
Route::get('/api/commandes/{reference}/etat', [OrderController::class, 'status'])->name('order.status');

/*
|--------------------------------------------------------------------------
| Chatbot (session context â†’ web middleware)
|--------------------------------------------------------------------------
*/

Route::post('/api/chat', [ChatbotController::class, 'chat'])->middleware('throttle:30,1')->name('chatbot.chat');
Route::post('/api/chat/reset', [ChatbotController::class, 'reset'])->name('chatbot.reset');

/*
|--------------------------------------------------------------------------
| Delivery drivers
|--------------------------------------------------------------------------
*/

Route::prefix('espace-livreur')->name('driver.')->group(function () {
    Route::get('/connexion', [DriverDashboard::class, 'showLogin'])->name('login');
    Route::post('/connexion', [DriverDashboard::class, 'login'])->name('login.attempt');
    Route::middleware('driver')->group(function () {
        Route::get('/', [DriverDashboard::class, 'index'])->name('dashboard');
        Route::post('/deconnexion', [DriverDashboard::class, 'logout'])->name('logout');
        Route::post('/presence', [DriverDashboard::class, 'heartbeat'])->name('heartbeat');
        Route::get('/commandes/actives', [DriverDashboard::class, 'orders'])->name('orders.active');
        Route::patch('/commandes/{order}/statut', [DriverDashboard::class, 'updateStatus'])->name('orders.status');
    });
});

/*
|--------------------------------------------------------------------------
| Partner restaurants — "Espace restaurant" (own login + own back-office)
|--------------------------------------------------------------------------
*/

Route::prefix('espace-restaurant')->name('restaurant.')->group(function () {
    Route::get('/connexion', [Partner\AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [Partner\AuthController::class, 'login'])->name('login.attempt');
    Route::post('/deconnexion', [Partner\AuthController::class, 'logout'])->name('logout');
    Route::get('/commandes/nouvelles', [Partner\OrderController::class, 'newOrders'])->middleware('restaurant')->name('orders.new');

    // Everything below is scoped to the authenticated partner's restaurant.
    Route::middleware(['restaurant'])->group(function () {
        Route::get('/', [Partner\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/produits', [Partner\ProductController::class, 'index'])->name('products.index');
        Route::get('/produits/creation', [Partner\ProductController::class, 'create'])->name('products.create');
        Route::post('/produits', [Partner\ProductController::class, 'store'])->name('products.store');
        Route::get('/produits/{product}/modifier', [Partner\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/produits/{product}', [Partner\ProductController::class, 'update'])->name('products.update');
        Route::post('/produits/{product}/basculer', [Partner\ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/produits/{product}', [Partner\ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/commandes', [Partner\OrderController::class, 'index'])->name('orders.index');
        Route::get('/commandes/{order}', [Partner\OrderController::class, 'show'])->name('orders.show');
        Route::patch('/commandes/{order}/statut', [Partner\OrderController::class, 'updateStatus'])->name('orders.status');
    });
});

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/connexion', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [Admin\AuthController::class, 'login'])->name('login.attempt');
    Route::post('/deconnexion', [Admin\AuthController::class, 'logout'])->name('logout');

    // Everything below requires an authenticated, active PLATFORM account:
    // partner restaurants are bounced to their own area by the "platform" guard.
    Route::middleware(['auth.active', 'platform'])->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Products — staff & admin
        Route::middleware('can:manage,\'products\'')->group(function () {
            Route::get('/produits', [Admin\ProductController::class, 'index'])->name('products.index');
            Route::get('/produits/creation', [Admin\ProductController::class, 'create'])->name('products.create');
            Route::post('/produits', [Admin\ProductController::class, 'store'])->name('products.store');
            Route::get('/produits/{product}/modifier', [Admin\ProductController::class, 'edit'])->name('products.edit');
            Route::put('/produits/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
            Route::post('/produits/{product}/basculer', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
            Route::delete('/produits/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');
        });

        // Categories — staff & admin
        Route::middleware('can:manage,\'categories\'')->group(function () {
            Route::get('/categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
            Route::post('/categories/{category}/basculer', [Admin\CategoryController::class, 'toggle'])->name('categories.toggle');
            Route::delete('/categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
        });

        // Orders — staff & admin
        Route::middleware('can:manage,\'orders\'')->group(function () {
            Route::get('/commandes', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('/commandes/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::patch('/commandes/{order}/statut', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        });

        // Contact messages — staff & admin
        Route::middleware('can:manage,\'messages\'')->group(function () {
            Route::get('/messages', [Admin\MessageController::class, 'index'])->name('messages.index');
            Route::get('/messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
            Route::delete('/messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');
        });

        // Settings + delivery zones — ADMIN ONLY (§4.1)
        Route::middleware('can:manage,\'settings\'')->group(function () {
            Route::get('/parametres', [Admin\SettingController::class, 'edit'])->name('settings');
            Route::post('/parametres', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::post('/zones', [Admin\SettingController::class, 'storeZone'])->name('zones.store');
            Route::put('/zones/{zone}', [Admin\SettingController::class, 'updateZone'])->name('zones.update');
            Route::post('/zones/{zone}/basculer', [Admin\SettingController::class, 'toggleZone'])->name('zones.toggle');
            Route::delete('/zones/{zone}', [Admin\SettingController::class, 'destroyZone'])->name('zones.destroy');
        });

        // Partner restaurants (marketplace tenants) — ADMIN ONLY
        Route::middleware('can:manage,\'restaurants\'')->group(function () {
            Route::get('/restaurants', [Admin\RestaurantController::class, 'index'])->name('restaurants.index');
            Route::get('/restaurants/creation', [Admin\RestaurantController::class, 'create'])->name('restaurants.create');
            Route::post('/restaurants', [Admin\RestaurantController::class, 'store'])->name('restaurants.store');
            Route::get('/restaurants/{restaurant}/modifier', [Admin\RestaurantController::class, 'edit'])->name('restaurants.edit');
            Route::put('/restaurants/{restaurant}', [Admin\RestaurantController::class, 'update'])->name('restaurants.update');
            Route::post('/restaurants/{restaurant}/basculer', [Admin\RestaurantController::class, 'toggle'])->name('restaurants.toggle');
        });

        // Internal accounts — ADMIN ONLY (§4.1)
        Route::middleware('can:manage,\'users\'')->group(function () {
            Route::get('/utilisateurs', [Admin\UserController::class, 'index'])->name('users.index');
            Route::post('/utilisateurs', [Admin\UserController::class, 'store'])->name('users.store');
            Route::put('/utilisateurs/{user}', [Admin\UserController::class, 'update'])->name('users.update');
            Route::post('/utilisateurs/{user}/mot-de-passe', [Admin\UserController::class, 'resetPassword'])->name('users.password');
            Route::delete('/utilisateurs/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
        });

        // Audit log — ADMIN ONLY
        Route::middleware('can:manage,\'audit\'')->group(function () {
            Route::get('/journal', [Admin\AuditLogController::class, 'index'])->name('audit');
        });
    });
});
