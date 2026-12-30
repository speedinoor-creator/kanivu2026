<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('food_sponsorships') && ! Schema::hasColumn('food_sponsorships', 'booking_rule')) {
            Schema::table('food_sponsorships', function (Blueprint $table): void {
                $table->json('booking_rule')->nullable()->after('batch_group_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('food_sponsorships') && Schema::hasColumn('food_sponsorships', 'booking_rule')) {
            Schema::table('food_sponsorships', function (Blueprint $table): void {
                $table->dropColumn('booking_rule');
            });
        }
    }
};
