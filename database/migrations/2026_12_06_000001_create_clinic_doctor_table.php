<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which doctors serve at which clinic (chamber). A link table with its own id
 * and timestamps, so details about a doctor at one clinic (room, days, share,
 * joined/left) can be added here later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_doctor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['clinic_id', 'doctor_id']);
            $table->index('doctor_id');
        });

        // Start from the clinics doctors already have sittings at
        DB::table('clinic_doctor')->insertUsing(
            ['clinic_id', 'doctor_id', 'created_at', 'updated_at'],
            DB::table('doctor_schedules')
                ->whereNotNull('clinic_id')
                ->groupBy('clinic_id', 'doctor_id')
                ->select('clinic_id', 'doctor_id', DB::raw('MIN(created_at)'), DB::raw('MAX(updated_at)'))
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_doctor');
    }
};
