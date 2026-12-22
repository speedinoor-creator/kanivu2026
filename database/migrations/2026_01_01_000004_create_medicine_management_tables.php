<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('residents', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 150);
            $table->unsignedSmallInteger('age')->nullable();
            $table->string('gender', 20)->default('female'); // male, female, other
            $table->string('room_number', 30)->nullable();
            $table->text('health_conditions')->nullable();
            $table->text('allergies')->nullable();
            $table->string('emergency_contact', 120)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('medicine_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete();
            $table->string('medicine_name', 150);
            $table->string('dosage', 80);
            $table->time('administration_time')->index();
            $table->string('meal_relation', 30)->default('after_food'); // before_food, after_food, with_food, empty_stomach, anytime
            $table->date('start_date')->index();
            $table->date('end_date')->nullable()->index();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('medicine_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_schedule_id')->constrained('medicine_schedules')->cascadeOnDelete();
            $table->foreignId('resident_id')->constrained('residents')->cascadeOnDelete();
            $table->date('log_date')->index();
            $table->string('status', 20)->index(); // given, skipped
            $table->foreignId('administered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('administered_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['medicine_schedule_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_logs');
        Schema::dropIfExists('medicine_schedules');
        Schema::dropIfExists('residents');
    }
};

