<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('code', 20)->unique();
            $table->string('type', 20)->default('mixed'); // income, expense, mixed
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_id')->constrained('ledgers')->restrictOnDelete();
            $table->date('transaction_date')->index();
            $table->string('entry_type', 20)->index(); // credit, debit
            $table->unsignedBigInteger('amount_paise');
            $table->string('payment_mode', 30)->default('cash')->index(); // cash, upi, bank_transfer, cheque, other
            $table->string('reference_number', 100)->nullable();
            $table->string('party_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->string('voucher_number', 50)->nullable()->unique();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('ledgers');
    }
};

