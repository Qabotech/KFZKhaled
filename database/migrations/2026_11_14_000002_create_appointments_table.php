<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name', 120);
            $table->string('email', 190);
            $table->string('phone', 40);
            $table->string('vehicle_plate', 12);
            $table->string('vehicle_make', 60);
            $table->string('vehicle_model', 60)->nullable();
            $table->text('notes')->nullable();
            // Stored in UTC; displayed in config('shop.timezone').
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            // Backed by App\Enums\AppointmentStatus (pending/confirmed/cancelled/completed).
            $table->string('status', 16)->default('pending');
            $table->uuid('cancellation_token')->unique();
            // HMAC of the client IP (never the raw IP).
            $table->char('ip_hash', 64)->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['starts_at', 'ends_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
