<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('location_updated_at')->nullable();
            $table->index(['role', 'available', 'last_seen_at']);
        });

        Schema::table('restaurants', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('courier_id')->nullable()->after('restaurant_id')
                ->constrained('users')->nullOnDelete();
            $table->index(['status', 'courier_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'staff', 'restaurant', 'driver') NOT NULL DEFAULT 'staff'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('users')->where('role', 'driver')->update(['role' => 'staff']);
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'staff', 'restaurant') NOT NULL DEFAULT 'staff'");
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status', 'courier_id']);
            $table->dropConstrainedForeignId('courier_id');
        });

        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'available', 'last_seen_at']);
            $table->dropColumn(['latitude', 'longitude', 'last_seen_at', 'location_updated_at']);
        });
    }
};
