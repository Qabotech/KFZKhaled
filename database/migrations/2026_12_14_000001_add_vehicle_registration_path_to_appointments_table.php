<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional Fahrzeugschein upload from the booking wizard (step 4).
 * Path on the private "local" disk; the file is deleted together with the
 * appointment (see Appointment::booted()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('vehicle_registration_path')->nullable()->after('vehicle_model');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('vehicle_registration_path');
        });
    }
};
