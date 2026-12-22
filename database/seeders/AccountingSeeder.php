<?php

namespace Database\Seeders;

use App\Models\Ledger;
use App\Models\LedgerTransaction;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Seeder;

class AccountingSeeder extends Seeder
{
    public function run(): void
    {
        $accountant = User::where('username', 'accountant')->first();

        $ledgersData = [
            [
                'name' => 'Food Sponsorship',
                'slug' => 'food-sponsorship',
                'code' => 'FOOD',
                'type' => 'mixed',
                'description' => 'Annadanam meal sponsorship receipts and kitchen/groceries expenditure.',
                'is_active' => true,
            ],
            [
                'name' => 'Medical Care',
                'slug' => 'medical-care',
                'code' => 'MED',
                'type' => 'mixed',
                'description' => 'Medical donations, pharmacy bills, diagnostic lab tests, and doctor consultations.',
                'is_active' => true,
            ],
            [
                'name' => 'General Donation',
                'slug' => 'general-donation',
                'code' => 'GEN',
                'type' => 'income',
                'description' => 'Unrestricted charitable donations, CSR contributions, and monthly well-wisher support.',
                'is_active' => true,
            ],
            [
                'name' => 'Office Expenses',
                'slug' => 'office-expenses',
                'code' => 'OFF',
                'type' => 'expense',
                'description' => 'Electricity, water, telephone, stationery, facility upkeep, and statutory audit fees.',
                'is_active' => true,
            ],
        ];

        $ledgers = [];
        foreach ($ledgersData as $data) {
            $ledgers[$data['slug']] = Ledger::updateOrCreate(['slug' => $data['slug']], $data);
        }

        $transactions = [
            [
                'ledger' => 'food-sponsorship',
                'transaction_date' => today()->subDays(7),
                'entry_type' => 'credit',
                'amount_paise' => Money::toPaise('6000.00'),
                'payment_mode' => 'upi',
                'reference_number' => 'UPI-64829103',
                'party_name' => 'Kunnamkulam Merchants Welfare Wing',
                'description' => 'Full-day Annadanam sponsorship receipt',
                'voucher_number' => 'KNV-2026-0001',
            ],
            [
                'ledger' => 'food-sponsorship',
                'transaction_date' => today()->subDays(5),
                'entry_type' => 'debit',
                'amount_paise' => Money::toPaise('4850.50'),
                'payment_mode' => 'cash',
                'reference_number' => 'BILL-7712',
                'party_name' => 'Thrissur Provision Stores',
                'description' => 'Monthly rice, pulses, vegetables, and cooking oil purchase',
                'voucher_number' => 'KNV-2026-0002',
            ],
            [
                'ledger' => 'medical-care',
                'transaction_date' => today()->subDays(4),
                'entry_type' => 'credit',
                'amount_paise' => Money::toPaise('10000.00'),
                'payment_mode' => 'bank_transfer',
                'reference_number' => 'NEFT-9920144',
                'party_name' => 'Dr. Mathew George',
                'description' => 'Resident pharmacy & geriatric medical fund contribution',
                'voucher_number' => 'KNV-2026-0003',
            ],
            [
                'ledger' => 'medical-care',
                'transaction_date' => today()->subDays(3),
                'entry_type' => 'debit',
                'amount_paise' => Money::toPaise('3240.75'),
                'payment_mode' => 'upi',
                'reference_number' => 'PHM-31209',
                'party_name' => 'Janatha Medicals Kunnamkulam',
                'description' => 'Monthly maintenance medicines for residents (Amlodipine, Metformin, Thyronorm)',
                'voucher_number' => 'KNV-2026-0004',
            ],
            [
                'ledger' => 'general-donation',
                'transaction_date' => today()->subDays(2),
                'entry_type' => 'credit',
                'amount_paise' => Money::toPaise('25000.00'),
                'payment_mode' => 'cheque',
                'reference_number' => 'CHQ-550192',
                'party_name' => 'Malabar Charitable Foundation',
                'description' => 'General endowment support for Ente Veedu Kanivu residents',
                'voucher_number' => 'KNV-2026-0005',
            ],
            [
                'ledger' => 'office-expenses',
                'transaction_date' => today()->subDay(),
                'entry_type' => 'debit',
                'amount_paise' => Money::toPaise('2780.00'),
                'payment_mode' => 'bank_transfer',
                'reference_number' => 'KSEB-881203',
                'party_name' => 'KSEB Kunnamkulam Section',
                'description' => 'Campus electricity & water utility bill',
                'voucher_number' => 'KNV-2026-0006',
            ],
        ];

        foreach ($transactions as $tx) {
            $ledger = $ledgers[$tx['ledger']];
            unset($tx['ledger']);

            LedgerTransaction::updateOrCreate(
                ['voucher_number' => $tx['voucher_number']],
                array_merge($tx, [
                    'ledger_id' => $ledger->id,
                    'recorded_by' => $accountant?->id,
                ])
            );
        }
    }
}

