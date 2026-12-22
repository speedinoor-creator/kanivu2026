<?php

namespace Database\Seeders;

use App\Models\FoodSponsorship;
use App\Models\StandbyDonor;
use App\Models\User;
use App\Services\ReminderService;
use App\Support\Money;
use Illuminate\Database\Seeder;

class FoodSponsorshipSeeder extends Seeder
{
    public function run(): void
    {
        $staff = User::where('username', 'staff')->first();

        $sponsorships = [
            [
                'sponsorship_date' => today(),
                'meal_type' => 'lunch',
                'donor_name' => 'Sreejith & Family, Kunnamkulam',
                'donor_phone' => '+91 94471 88210',
                'donor_email' => 'sreejith@example.com',
                'occasion' => 'birthday',
                'occasion_person_name' => 'Baby Aditi',
                'amount_paise' => Money::toPaise('3000.00'),
                'remarks' => 'Special payasam requested for lunch.',
                'reminder_frequency' => 'yearly',
                'next_reminder_date' => today()->addYear()->subWeek(),
                'status' => 'confirmed',
            ],
            [
                'sponsorship_date' => today(),
                'meal_type' => 'dinner',
                'donor_name' => 'Dr. Mathew George',
                'donor_phone' => '+91 98470 33912',
                'donor_email' => 'mathew.g@example.com',
                'occasion' => 'memorial',
                'occasion_person_name' => 'Late Prof. George Varghese',
                'amount_paise' => Money::toPaise('2000.00'),
                'remarks' => 'Simple vegetarian dinner.',
                'reminder_frequency' => 'yearly',
                'next_reminder_date' => today(), // Due today for demo!
                'status' => 'confirmed',
            ],
            [
                'sponsorship_date' => today()->addDays(2),
                'meal_type' => 'full_day',
                'donor_name' => 'Kunnamkulam Merchants Welfare Wing',
                'donor_phone' => '+91 94950 44120',
                'donor_email' => null,
                'occasion' => 'other',
                'occasion_person_name' => null,
                'amount_paise' => Money::toPaise('6000.00'),
                'remarks' => 'Monthly community Annadanam commitment.',
                'reminder_frequency' => 'monthly',
                'next_reminder_date' => today()->subDay(), // Overdue reminder for demo!
                'status' => 'confirmed',
            ],
            [
                'sponsorship_date' => today()->addDays(5),
                'meal_type' => 'breakfast',
                'donor_name' => 'Nisha & Vivek',
                'donor_phone' => '+91 97440 77881',
                'donor_email' => 'nishavivek@example.com',
                'occasion' => 'anniversary',
                'occasion_person_name' => '10th Wedding Anniversary',
                'amount_paise' => Money::toPaise('1500.00'),
                'remarks' => 'Idli, sambar, and fruit.',
                'reminder_frequency' => 'weekly',
                'next_reminder_date' => today()->addDays(5),
                'status' => 'confirmed',
            ],
        ];

        foreach ($sponsorships as $row) {
            FoodSponsorship::updateOrCreate(
                [
                    'sponsorship_date' => $row['sponsorship_date']->toDateString(),
                    'meal_type' => $row['meal_type'],
                    'donor_phone' => $row['donor_phone'],
                ],
                array_merge($row, ['created_by' => $staff?->id])
            );
        }

        app(ReminderService::class)->generateDueReminders(today());

        $standbyDonors = [
            [
                'donor_name' => 'Haji Abdul Kareem, Kunnamkulam',
                'donor_phone' => '+91 94470 55102',
                'donor_email' => 'kareem.kkm@example.com',
                'preferred_meal' => 'any',
                'notes' => 'Call anytime there is an unbooked meal slot.',
                'is_active' => true,
            ],
            [
                'donor_name' => 'Fathima & Brothers Charity Circle',
                'donor_phone' => '+91 98462 77019',
                'donor_email' => null,
                'preferred_meal' => 'full_day',
                'notes' => 'Available on short notice for Friday or urgent full-day sponsorships.',
                'is_active' => true,
            ],
        ];

        foreach ($standbyDonors as $donor) {
            StandbyDonor::updateOrCreate(
                ['donor_phone' => $donor['donor_phone']],
                array_merge($donor, ['created_by' => $staff?->id])
            );
        }
    }
}
