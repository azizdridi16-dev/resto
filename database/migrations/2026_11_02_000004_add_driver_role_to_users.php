<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Delivery drivers ("livreurs"):
 *  - new `driver` role: an employee who only accepts and delivers orders
 *    through /espace-livreur;
 *  - `users.available`: whether a driver currently accepts new deliveries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('available')->default(true)->after('active');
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

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('available');
        });
    }
};
