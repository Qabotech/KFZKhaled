<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_slots', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            // Both null = the whole day is blocked. Wall-clock times in config('shop.timezone').
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('reason', 190)->nullable();
            $table->timestamps();

            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_slots');
    }
};
