<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monthly_donor_id')->constrained('monthly_donors')->cascadeOnDelete();
            $table->string('collection_month', 7)->index();
            $table->date('due_date');
            $table->unsignedBigInteger('expected_amount_paise');
            $table->unsignedBigInteger('collected_amount_paise')->nullable();
            $table->date('collected_date')->nullable();
            $table->string('entry_type', 20)->default('credit');
            $table->string('payment_mode', 30)->nullable();
            $table->string('receipt_number', 100)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('reference_note')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('accounting_transaction_id')->nullable();
            $table->timestamps();

            $table->unique(['monthly_donor_id', 'collection_month']);
            $table->foreign('accounting_transaction_id')
                ->references('id')
                ->on('ledger_transactions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_collections');
    }
};
