<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_sponsorships', function (Blueprint $table) {
            $table->string('booking_type', 25)->default('single')->index()->after('status');
            $table->uuid('batch_group_id')->nullable()->index()->after('booking_type');
        });

        Schema::create('standby_donors', function (Blueprint $table) {
            $table->id();
            $table->string('donor_name', 150);
            $table->string('donor_phone', 25)->index();
            $table->string('donor_email', 160)->nullable();
            $table->string('preferred_meal', 30)->default('any'); // any, breakfast, lunch, dinner, full_day
            $table->text('notes')->nullable();
            $table->date('last_called_date')->nullable();
            $table->date('last_sponsored_date')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standby_donors');

        Schema::table('food_sponsorships', function (Blueprint $table) {
            $table->dropColumn(['booking_type', 'batch_group_id']);
        });
    }
};

