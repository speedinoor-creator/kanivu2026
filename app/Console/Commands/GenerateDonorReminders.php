<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateDonorReminders extends Command
{
    protected $signature = 'reminders:generate {--date= : Generate reminders due on or before YYYY-MM-DD}';

    protected $description = 'Generate due weekly, monthly, and yearly food sponsorship donor reminders';

    public function handle(ReminderService $reminderService): int
    {
        $asOf = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))
            : today();

        $count = $reminderService->generateDueReminders($asOf);

        $this->info("Generated {$count} donor reminder(s) for {$asOf->toDateString()}.");

        return self::SUCCESS;
    }
}

