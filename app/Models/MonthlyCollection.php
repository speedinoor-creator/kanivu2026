<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyCollection extends Model
{
    protected $fillable = [
        'monthly_donor_id',
        'collection_month',
        'due_date',
        'expected_amount_paise',
        'collected_amount_paise',
        'collected_date',
        'entry_type',
        'payment_mode',
        'receipt_number',
        'status',
        'reference_note',
        'collected_by',
        'verified_by',
        'verified_at',
        'accounting_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'collected_date' => 'date',
            'verified_at' => 'datetime',
            'expected_amount_paise' => 'integer',
            'collected_amount_paise' => 'integer',
        ];
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(MonthlyDonor::class, 'monthly_donor_id');
    }

    public function ledgerTransaction(): BelongsTo
    {
        return $this->belongsTo(LedgerTransaction::class, 'accounting_transaction_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
