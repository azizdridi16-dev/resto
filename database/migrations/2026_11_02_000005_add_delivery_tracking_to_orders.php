<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Delivery tracking:
 *  - `driver_id`   the employee who accepted the delivery;
 *  - `client_lat` / `client_lng` the customer's position captured at
 *    checkout (the order is located by the customer's GPS position);
 *  - timestamps for the dispatch / delivery moments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('driver_id')->nullable()->after('restaurant_id')
                ->constrained('users')->nullOnDelete();
            $table->decimal('client_lat', 10, 7)->nullable()->after('address');
            $table->decimal('client_lng', 10, 7)->nullable()->after('client_lat');
            $table->timestamp('dispatched_at')->nullable()->after('status');
            $table->timestamp('delivered_at')->nullable()->after('dispatched_at');

            $table->index('driver_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('driver_id');
            $table->dropColumn(['client_lat', 'client_lng', 'dispatched_at', 'delivered_at']);
        });
    }
};
