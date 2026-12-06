<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The assistant's side: which doctor an assistant works for, the doctor's
 * weekly schedule with visit fees, appointments (serials) and notifications.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // For assistants: the doctor whose appointments they keep
            $table->foreignId('doctor_id')->nullable()->after('role')->constrained('users')->nullOnDelete();
        });

        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('clinic_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('weekday');                 // 0 = Sunday … 6 = Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('max_patients')->nullable();
            $table->decimal('new_fee', 8, 2)->default(0);
            $table->decimal('follow_up_fee', 8, 2)->default(0);
            $table->decimal('report_fee', 8, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['doctor_id', 'weekday']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('clinic_id')->nullable()->constrained()->nullOnDelete();
            $table->date('appointment_date');
            $table->unsignedSmallInteger('serial_no');
            $table->time('expected_time')->nullable();
            $table->enum('visit_type', ['new', 'follow_up', 'report'])->default('new');
            $table->decimal('fee', 8, 2)->default(0);
            $table->boolean('fee_paid')->default(false);
            // booked → arrived → ready (doctor is told) → seen (prescription finalised) → done (assistant closes it)
            $table->enum('status', ['booked', 'arrived', 'ready', 'seen', 'done', 'cancelled'])->default('booked');
            $table->string('note', 255)->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['doctor_id', 'appointment_date', 'serial_no']);
            $table->index(['appointment_date', 'status']);
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('appointment_id')->nullable()->after('clinic_id')->constrained()->nullOnDelete();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::table('prescriptions', fn (Blueprint $t) => $t->dropConstrainedForeignId('appointment_id'));
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('doctor_schedules');
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('doctor_id'));
    }
};
