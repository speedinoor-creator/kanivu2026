<?php

namespace Database\Seeders;

use App\Models\MedicineLog;
use App\Models\MedicineSchedule;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $caretaker = User::where('username', 'caretaker')->first();
        $nowTime = now()->format('H:i:00');
        $plus30Time = now()->addMinutes(25)->format('H:i:00');

        $residentsData = [
            [
                'full_name' => 'Narayani Amma',
                'age' => 76,
                'gender' => 'female',
                'room_number' => 'Ward A-1',
                'health_conditions' => 'Hypertension, Mild Osteoarthritis',
                'allergies' => 'Sulfa drugs',
                'emergency_contact' => 'Mr. Krishnan (Son) • +91 94471 10201',
                'schedules' => [
                    [
                        'medicine_name' => 'Amlodipine 5mg',
                        'dosage' => '1 Tablet',
                        'administration_time' => '08:00:00',
                        'meal_relation' => 'after_food',
                        'instructions' => 'Check blood pressure before administering.',
                    ],
                    [
                        'medicine_name' => 'Calcium + Vitamin D3',
                        'dosage' => '1 Tablet',
                        'administration_time' => $nowTime,
                        'meal_relation' => 'after_food',
                        'instructions' => 'Give with warm water.',
                    ],
                ],
            ],
            [
                'full_name' => 'Thomas Joseph',
                'age' => 71,
                'gender' => 'male',
                'room_number' => 'Ward B-3',
                'health_conditions' => 'Type 2 Diabetes, Mild Asthma',
                'allergies' => 'Penicillin',
                'emergency_contact' => 'Mrs. Molly (Sister) • +91 98461 20402',
                'schedules' => [
                    [
                        'medicine_name' => 'Metformin 500mg',
                        'dosage' => '1 Tablet',
                        'administration_time' => $plus30Time,
                        'meal_relation' => 'with_food',
                        'instructions' => 'Verify meal intake before dose.',
                    ],
                    [
                        'medicine_name' => 'Atorvastatin 10mg',
                        'dosage' => '1 Tablet',
                        'administration_time' => '21:00:00',
                        'meal_relation' => 'after_food',
                        'instructions' => 'Bedtime dose.',
                    ],
                ],
            ],
            [
                'full_name' => 'Kamalam Devi',
                'age' => 68,
                'gender' => 'female',
                'room_number' => 'Ward A-4',
                'health_conditions' => 'Hypothyroidism, Gastric Reflux',
                'allergies' => 'None known',
                'emergency_contact' => 'Trust Office Emergency • +91 94470 11001',
                'schedules' => [
                    [
                        'medicine_name' => 'Thyronorm 50mcg',
                        'dosage' => '1 Tablet',
                        'administration_time' => '06:30:00',
                        'meal_relation' => 'empty_stomach',
                        'instructions' => 'Wait 30 minutes before morning tea.',
                    ],
                    [
                        'medicine_name' => 'Pantoprazole 40mg',
                        'dosage' => '1 Capsule',
                        'administration_time' => '19:30:00',
                        'meal_relation' => 'before_food',
                        'instructions' => '30 minutes prior to dinner.',
                    ],
                ],
            ],
        ];

        foreach ($residentsData as $item) {
            $schedules = $item['schedules'];
            unset($item['schedules']);

            $resident = Resident::updateOrCreate(
                ['full_name' => $item['full_name']],
                array_merge($item, ['is_active' => true])
            );

            foreach ($schedules as $idx => $sched) {
                $schedule = MedicineSchedule::updateOrCreate(
                    [
                        'resident_id' => $resident->id,
                        'medicine_name' => $sched['medicine_name'],
                    ],
                    [
                        'dosage' => $sched['dosage'],
                        'administration_time' => $sched['administration_time'],
                        'meal_relation' => $sched['meal_relation'],
                        'start_date' => today()->subDays(15),
                        'end_date' => null,
                        'instructions' => $sched['instructions'],
                        'is_active' => true,
                        'created_by' => $caretaker?->id,
                    ]
                );

                // Seed one morning dose already marked given so dashboard shows live progress
                if ($sched['administration_time'] === '06:30:00') {
                    MedicineLog::firstOrCreate(
                        [
                            'medicine_schedule_id' => $schedule->id,
                            'log_date' => today()->toDateString(),
                        ],
                        [
                            'resident_id' => $resident->id,
                            'status' => 'given',
                            'administered_by' => $caretaker?->id,
                            'administered_at' => today()->setTime(6, 35),
                            'notes' => 'Morning empty stomach dose completed on time.',
                        ]
                    );
                }
            }
        }
    }
}

