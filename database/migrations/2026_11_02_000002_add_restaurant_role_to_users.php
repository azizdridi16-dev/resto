<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the "restaurant" role: a partner restaurant manager who only
 * ever sees his own offers through /espace-restaurant.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            // SQLite/pgsql have no ALTER ... MODIFY for enum columns; the
            // application enforces the allowed roles anyway.
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'staff', 'restaurant') NOT NULL DEFAULT 'staff'");
    }

    public function down(): void
    {
        // Avoid truncating partner accounts when rolling back.
        DB::table('users')->where('role', 'restaurant')->update(['role' => 'staff']);

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff'");
    }
};
