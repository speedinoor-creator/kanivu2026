<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_schedules', function (Blueprint $table) {
            $table->string('frequency', 20)->default('daily')->index()->after('meal_relation');
            $table->json('days_of_week')->nullable()->after('frequency');
            $table->unsignedTinyInteger('day_of_month')->nullable()->after('days_of_week');
        });
    }

    public function down(): void
    {
        Schema::table('medicine_schedules', function (Blueprint $table) {
            $table->dropColumn(['frequency', 'days_of_week', 'day_of_month']);
        });
    }
};

