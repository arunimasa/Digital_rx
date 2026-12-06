<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual prescription templates are replaced by disease templates that are
 * learned from each doctor's finalised prescriptions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('template_tests');
        Schema::dropIfExists('template_medicines');
        Schema::dropIfExists('prescription_templates');
    }

    public function down(): void
    {
        Schema::create('prescription_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('complaints')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('advice')->nullable();
            $table->boolean('is_shared')->default(false);
            $table->timestamps();
            $table->index(['doctor_id', 'name']);
        });
        Schema::create('template_medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('prescription_templates')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->string('dose', 100)->nullable();
            $table->string('timing', 100)->nullable();
            $table->string('duration', 100)->nullable();
            $table->string('instruction', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('template_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('prescription_templates')->cascadeOnDelete();
            $table->string('test_name', 191);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }
};
