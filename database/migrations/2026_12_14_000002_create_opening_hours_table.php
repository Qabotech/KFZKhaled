<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Weekly opening hours, edited in /admin/oeffnungszeiten.
 * One row per opening interval; a closed day is one row with null times.
 * Empty table = not set in the admin, config('shop.opening_hours') is used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday'); // ISO: 1 = Montag … 7 = Sonntag
            $table->string('opens_at', 5)->nullable(); // "HH:MM", wall-clock in shop timezone
            $table->string('closes_at', 5)->nullable();
            $table->timestamps();

            $table->index('weekday');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_hours');
    }
};
