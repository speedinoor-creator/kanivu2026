<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_sponsorships', function (Blueprint $table) {
            $table->id();
            $table->date('sponsorship_date')->index();
            $table->string('meal_type', 30)->index(); // breakfast, lunch, dinner, full_day
            $table->string('donor_name', 150);
            $table->string('donor_phone', 25)->index();
            $table->string('donor_email', 160)->nullable();
            $table->string('occasion', 40)->default('other')->index(); // birthday, anniversary, memorial, other
            $table->string('occasion_person_name', 150)->nullable();
            $table->unsignedBigInteger('amount_paise')->default(0);
            $table->text('remarks')->nullable();
            $table->string('reminder_frequency', 20)->default('none')->index(); // none, weekly, monthly, yearly
            $table->date('next_reminder_date')->nullable()->index();
            $table->string('status', 20)->default('confirmed')->index(); // confirmed, completed, cancelled
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('donor_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_sponsorship_id')->constrained('food_sponsorships')->cascadeOnDelete();
            $table->date('due_date')->index();
            $table->string('frequency', 20); // weekly, monthly, yearly
            $table->string('status', 20)->default('pending')->index(); // pending, sent, dismissed
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['food_sponsorship_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_reminders');
        Schema::dropIfExists('food_sponsorships');
    }
};

