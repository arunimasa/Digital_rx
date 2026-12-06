<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The prescription becomes a master row with detail tables:
 * vitals, diagnoses, investigations (tests), advice and follow-up visits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('hospital_id')->nullable()->after('doctor_id')->constrained()->nullOnDelete();
            $table->foreignId('clinic_id')->nullable()->after('hospital_id')->constrained()->nullOnDelete();
        });

        Schema::create('prescription_vitals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vital_id')->constrained()->restrictOnDelete();
            $table->string('value', 20);
            $table->timestamps();

            $table->unique(['prescription_id', 'vital_id']);
        });

        Schema::create('prescription_diagnoses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('diagnosis_id')->constrained('diagnoses')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);   // 1 = main diagnosis
            $table->timestamps();

            $table->unique(['prescription_id', 'diagnosis_id']);
            $table->index(['diagnosis_id', 'sort_order']);
        });

        Schema::create('prescription_investigations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->constrained('tests')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['prescription_id', 'test_id']);
        });

        Schema::create('prescription_advices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('advice_id')->constrained('advices')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['prescription_id', 'advice_id']);
        });

        Schema::create('prescription_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->cascadeOnDelete();
            $table->date('visit_date');
            $table->string('note', 191)->nullable();       // e.g. "with CBC report"
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('visit_date');
        });

        Schema::table('prescription_medicines', function (Blueprint $table) {
            $table->string('remarks', 255)->nullable()->after('instruction');
        });
    }

    public function down(): void
    {
        Schema::table('prescription_medicines', fn (Blueprint $t) => $t->dropColumn('remarks'));
        Schema::dropIfExists('prescription_follow_ups');
        Schema::dropIfExists('prescription_advices');
        Schema::dropIfExists('prescription_investigations');
        Schema::dropIfExists('prescription_diagnoses');
        Schema::dropIfExists('prescription_vitals');
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('clinic_id');
            $table->dropConstrainedForeignId('hospital_id');
        });
    }
};
