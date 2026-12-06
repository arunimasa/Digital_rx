<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lists the prescription picks from: hospitals and their clinics (chambers),
 * vitals, diagnoses, tests and advice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospitals', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('address', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('address', 255)->nullable();   // room / floor / street
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['hospital_id', 'name']);
        });

        Schema::create('vitals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();          // bp, pulse, temperature …
            $table->string('name_en', 60);
            $table->string('name_bn', 60)->nullable();
            $table->string('unit', 20)->nullable();
            $table->enum('kind', ['number', 'bp', 'text'])->default('number');
            $table->decimal('min_value', 8, 2)->nullable();
            $table->decimal('max_value', 8, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('diagnoses', function (Blueprint $table) {
            $table->id();
            $table->string('name_en', 150)->unique();
            $table->string('name_bn', 150)->nullable();
            $table->string('icd10', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('advices', function (Blueprint $table) {
            $table->id();
            $table->string('text', 191);
            $table->enum('language', ['bn', 'en'])->default('bn');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['text', 'language']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advices');
        Schema::dropIfExists('tests');
        Schema::dropIfExists('diagnoses');
        Schema::dropIfExists('vitals');
        Schema::dropIfExists('clinics');
        Schema::dropIfExists('hospitals');
    }
};
