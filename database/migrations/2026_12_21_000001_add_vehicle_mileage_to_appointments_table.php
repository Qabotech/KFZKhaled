<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional Kilometerstand from the booking wizard (step 2, "Ihr Fahrzeug").
 * Whole kilometres; null = not given.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedInteger('vehicle_mileage')->nullable()->after('vehicle_model');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('vehicle_mileage');
        });
    }
};
