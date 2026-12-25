<?php

namespace App\Services;

use App\Models\DonorReminder;
use App\Models\FoodSponsorship;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReminderService
{
    /**
     * Generate donor reminders for all active sponsorships due on or before $asOf.
     */
    public function generateDueReminders(?Carbon $asOf = null): int
    {
        $cutoff = ($asOf ?? today())->copy()->startOfDay();
        $createdCount = 0;

        $sponsorships = FoodSponsorship::dueForReminder($cutoff)->get();

        foreach ($sponsorships as $sponsorship) {
            DB::transaction(function () use ($sponsorship, $cutoff, &$createdCount): void {
                $iterations = 0;
                $dueDate = $sponsorship->next_reminder_date?->copy()->startOfDay();

                while ($dueDate && $dueDate->lte($cutoff) && $iterations < 52) {
                    if (! $sponsorship->matchesReminderDate($dueDate)) {
                        $dueDate = $sponsorship->nextReminderDateAfter($dueDate);
                        $iterations++;

                        continue;
                    }

                    $alreadyExists = DonorReminder::query()
                        ->where('food_sponsorship_id', $sponsorship->id)
                        ->whereDate('due_date', $dueDate->toDateString())
                        ->exists();

                    if (! $alreadyExists) {
                        DonorReminder::create([
                            'food_sponsorship_id' => $sponsorship->id,
                            'due_date' => $dueDate->toDateString(),
                            'frequency' => $sponsorship->reminder_frequency,
                            'status' => 'pending',
                            'notes' => sprintf(
                                'Scheduled %s reminder for %s (%s)',
                                $sponsorship->reminder_frequency,
                                $sponsorship->donor_name,
                                $sponsorship->mealTypeLabel()
                            ),
                        ]);
                        $createdCount++;
                    }

                    $dueDate = $sponsorship->nextReminderDateAfter($dueDate);
                    $iterations++;
                }

                $sponsorship->next_reminder_date = $dueDate?->toDateString();
                $sponsorship->save();
            });
        }

        return $createdCount;
    }

    /**
     * Safe daily fallback check when visiting Food Calendar or QR portal on environments without cron.
     */
    public function ensureDailyCheckRan(): void
    {
        $cacheKey = 'kanivu:reminders:daily_check:' . today()->toDateString();

        if (Cache::add($cacheKey, true, now()->endOfDay())) {
            $this->generateDueReminders(today());
        }
    }
}
