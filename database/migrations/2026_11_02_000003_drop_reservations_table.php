<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The platform is a food-DELIVERY marketplace: table reservations have
 * been removed completely (routes, views, model, back-office, settings).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reservations');
    }

    public function down(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->unsignedBigInteger('restaurant_id')->nullable();
            $table->string('customer_name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->date('reservation_date');
            $table->time('reservation_time');
            $table->unsignedSmallInteger('party_size');
            $table->enum('status', ['pending', 'confirmed', 'refused', 'cancelled'])->default('pending');
            $table->text('note')->nullable();
            $table->text('internal_note')->nullable();
            $table->timestamps();

            $table->index(['reservation_date', 'reservation_time']);
            $table->index('status');
        });
    }
};
