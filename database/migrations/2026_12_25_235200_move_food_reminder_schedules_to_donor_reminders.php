<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donor_reminders', function (Blueprint $table) {
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('meal_slot', 30)->nullable();
            $table->json('recurrence_weekdays')->nullable();
            $table->unsignedTinyInteger('recurrence_day')->nullable();
            $table->unsignedTinyInteger('recurrence_month')->nullable();
        });

        $recurrenceColumns = ['reminder_day_of_month', 'recurrence_weekday', 'recurrence_day', 'recurrence_month'];
        $existingColumns = array_values(array_filter(
            $recurrenceColumns,
            fn (string $column): bool => Schema::hasColumn('food_sponsorships', $column),
        ));

        if ($existingColumns !== []) {
            Schema::table('food_sponsorships', function (Blueprint $table) use ($existingColumns): void {
                $table->dropColumn($existingColumns);
            });
        }
    }

    public function down(): void
    {
        $reminderColumns = [
            'start_date',
            'end_date',
            'meal_slot',
            'recurrence_weekdays',
            'recurrence_day',
            'recurrence_month',
        ];
        $existingReminderColumns = array_values(array_filter(
            $reminderColumns,
            fn (string $column): bool => Schema::hasColumn('donor_reminders', $column),
        ));

        if ($existingReminderColumns !== []) {
            Schema::table('donor_reminders', function (Blueprint $table) use ($existingReminderColumns): void {
                $table->dropColumn($existingReminderColumns);
            });
        }

        $foodSponsorshipColumns = [
            'reminder_day_of_month' => fn (Blueprint $table) => $table->unsignedTinyInteger('reminder_day_of_month')->nullable(),
            'recurrence_weekday' => fn (Blueprint $table) => $table->unsignedTinyInteger('recurrence_weekday')->nullable(),
            'recurrence_day' => fn (Blueprint $table) => $table->unsignedTinyInteger('recurrence_day')->nullable(),
            'recurrence_month' => fn (Blueprint $table) => $table->unsignedTinyInteger('recurrence_month')->nullable(),
        ];

        foreach ($foodSponsorshipColumns as $column => $definition) {
            if (! Schema::hasColumn('food_sponsorships', $column)) {
                Schema::table('food_sponsorships', $definition);
            }
        }
    }
};
