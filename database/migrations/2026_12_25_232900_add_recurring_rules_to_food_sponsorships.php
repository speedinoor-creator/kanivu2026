<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_sponsorships', function (Blueprint $table) {
            $table->unsignedTinyInteger('recurrence_weekday')->nullable();
            $table->unsignedTinyInteger('recurrence_day')->nullable();
            $table->unsignedTinyInteger('recurrence_month')->nullable();
        });

        DB::table('food_sponsorships')
            ->whereIn('reminder_frequency', ['weekly', 'monthly', 'yearly'])
            ->select(['id', 'reminder_frequency', 'next_reminder_date', 'reminder_day_of_month'])
            ->orderBy('id')
            ->chunkById(500, function ($sponsorships): void {
                foreach ($sponsorships as $sponsorship) {
                    $nextDate = $sponsorship->next_reminder_date
                        ? Carbon::parse($sponsorship->next_reminder_date)
                        : null;

                    $recurrence = match ($sponsorship->reminder_frequency) {
                        'weekly' => $nextDate === null ? [] : ['recurrence_weekday' => $nextDate->dayOfWeek],
                        'monthly' => [
                            'recurrence_day' => $sponsorship->reminder_day_of_month ?? $nextDate?->day,
                        ],
                        'yearly' => $nextDate === null ? [] : [
                            'recurrence_day' => $nextDate->day,
                            'recurrence_month' => $nextDate->month,
                        ],
                        default => [],
                    };

                    if ($recurrence !== []) {
                        DB::table('food_sponsorships')
                            ->where('id', $sponsorship->id)
                            ->update($recurrence);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('food_sponsorships', function (Blueprint $table) {
            $table->dropColumn(['recurrence_weekday', 'recurrence_day', 'recurrence_month']);
        });
    }
};
