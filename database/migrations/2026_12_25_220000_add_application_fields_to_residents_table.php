<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->string('application_number', 100)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('name_ml', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_relationship', 100)->nullable();
            $table->text('guardian_address')->nullable();
            $table->string('guardian_phone', 50)->nullable();
            $table->string('occupation', 150)->nullable();
            $table->string('monthly_income', 80)->nullable();
            $table->string('category', 50)->nullable();
            $table->string('education', 150)->nullable();
            $table->text('identification_marks')->nullable();
            $table->text('joining_reason')->nullable();
            $table->string('declarant_name', 150)->nullable();
            $table->date('declaration_date')->nullable();
            $table->string('office_care_of', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('residents', function (Blueprint $table) {
            $table->dropColumn([
                'application_number',
                'photo_path',
                'name_ml',
                'address',
                'guardian_name',
                'guardian_relationship',
                'guardian_address',
                'guardian_phone',
                'occupation',
                'monthly_income',
                'category',
                'education',
                'identification_marks',
                'joining_reason',
                'declarant_name',
                'declaration_date',
                'office_care_of',
            ]);
        });
    }
};
