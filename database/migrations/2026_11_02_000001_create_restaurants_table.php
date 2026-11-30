<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-restaurant marketplace (Glovo-style):
 *  - a `restaurants` table holds every partner restaurant;
 *  - `restaurant_id` links users, products and orders
 *    to the restaurant they belong to (nullable: platform-level rows
 *    such as the super-admin stay global).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('cuisine')->nullable();        // "Pizza, Italien"
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->default('Tunis');
            $table->string('logo_path')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('opening_hours')->nullable();
            $table->decimal('rating', 3, 2)->default(4.50);
            $table->unsignedSmallInteger('delivery_minutes')->default(30);
            $table->decimal('delivery_fee', 8, 2)->default(0);
            $table->decimal('min_order', 8, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->index('active');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('restaurant_id')->nullable()->after('role')
                ->constrained()->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('restaurant_id')->nullable()->after('category_id')
                ->constrained()->nullOnDelete();
            $table->index(['restaurant_id', 'available']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('restaurant_id')->nullable()->after('reference')
                ->constrained()->nullOnDelete();
            $table->index('restaurant_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restaurant_id');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restaurant_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('restaurant_id');
        });

        Schema::dropIfExists('restaurants');
    }
};
