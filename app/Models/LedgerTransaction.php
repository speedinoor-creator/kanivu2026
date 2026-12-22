<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LedgerTransaction extends Model
{
    public const ENTRY_TYPES = [
        'credit' => 'Credit (Income)',
        'debit' => 'Debit (Expense)',
    ];

    public const PAYMENT_MODES = [
        'cash' => 'Cash',
        'upi' => 'UPI / QR',
        'bank_transfer' => 'Bank Transfer (NEFT/IMPS)',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    protected $fillable = [
        'ledger_id',
        'transaction_date',
        'entry_type',
        'amount_paise',
        'payment_mode',
        'reference_number',
        'party_name',
        'description',
        'voucher_number',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount_paise' => 'integer',
        ];
    }

    public function ledger(): BelongsTo
    {
        return $this->belongsTo(Ledger::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from) {
            $query->whereDate('transaction_date', '>=', $from);
        }
        if ($to) {
            $query->whereDate('transaction_date', '<=', $to);
        }

        return $query;
    }

    public function scopeForLedger(Builder $query, ?int $ledgerId): Builder
    {
        return $ledgerId ? $query->where('ledger_id', $ledgerId) : $query;
    }

    public function scopeCredits(Builder $query): Builder
    {
        return $query->where('entry_type', 'credit');
    }

    public function scopeDebits(Builder $query): Builder
    {
        return $query->where('entry_type', 'debit');
    }

    public function getFormattedAmountAttribute(): string
    {
        return Money::format((int) $this->amount_paise);
    }

    public function getAmountDecimalAttribute(): string
    {
        return Money::toDecimal((int) $this->amount_paise);
    }

    public function paymentModeLabel(): string
    {
        return self::PAYMENT_MODES[$this->payment_mode] ?? ucfirst((string) $this->payment_mode);
    }

    public function entryTypeLabel(): string
    {
        return self::ENTRY_TYPES[$this->entry_type] ?? ucfirst((string) $this->entry_type);
    }
}

