<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('medicine_schedules', 'dosage')) {
            Schema::table('medicine_schedules', function (Blueprint $table) {
                $table->string('dosage', 80)->nullable();
            });

            return;
        }

        Schema::table('medicine_schedules', function (Blueprint $table) {
            $table->string('dosage', 80)->nullable()->change();
        });
    }

    public function down(): void
    {
    }
};
