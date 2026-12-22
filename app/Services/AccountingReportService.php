<?php

namespace App\Services;

use App\Models\Ledger;
use App\Models\LedgerTransaction;
use App\Support\Money;
use Illuminate\Support\Collection;

class AccountingReportService
{
    /**
     * Build ledger-wise summary, overall totals, and filtered transaction rows using Eloquent.
     *
     * @param  array{from?: ?string, to?: ?string, ledger_id?: ?int, entry_type?: ?string, payment_mode?: ?string}  $filters
     * @return array{
     *     transactions: Collection<int, LedgerTransaction>,
     *     ledgerSummaries: Collection<int, array<string, mixed>>,
     *     totals: array{credit_paise: int, debit_paise: int, net_paise: int, count: int}
     * }
     */
    public function buildStatement(array $filters): array
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        $ledgerId = ! empty($filters['ledger_id']) ? (int) $filters['ledger_id'] : null;
        $entryType = $filters['entry_type'] ?? null;
        $paymentMode = $filters['payment_mode'] ?? null;

        $query = LedgerTransaction::query()
            ->with(['ledger', 'recorder'])
            ->dateRange($from, $to)
            ->forLedger($ledgerId);

        if ($entryType) {
            $query->where('entry_type', $entryType);
        }
        if ($paymentMode) {
            $query->where('payment_mode', $paymentMode);
        }

        $transactions = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        $ledgersQuery = Ledger::query()->orderBy('code');
        if ($ledgerId) {
            $ledgersQuery->whereKey($ledgerId);
        }
        $ledgers = $ledgersQuery->get();

        $grouped = $transactions->groupBy('ledger_id');

        $ledgerSummaries = $ledgers->map(function (Ledger $ledger) use ($grouped): array {
            /** @var Collection<int, LedgerTransaction> $items */
            $items = $grouped->get($ledger->id, collect());
            $creditPaise = (int) $items->where('entry_type', 'credit')->sum('amount_paise');
            $debitPaise = (int) $items->where('entry_type', 'debit')->sum('amount_paise');
            $netPaise = $creditPaise - $debitPaise;

            return [
                'ledger' => $ledger,
                'tx_count' => $items->count(),
                'credit_paise' => $creditPaise,
                'debit_paise' => $debitPaise,
                'net_paise' => $netPaise,
                'credit_formatted' => Money::format($creditPaise),
                'debit_formatted' => Money::format($debitPaise),
                'net_formatted' => Money::format($netPaise),
            ];
        });

        $totalCredit = (int) $transactions->where('entry_type', 'credit')->sum('amount_paise');
        $totalDebit = (int) $transactions->where('entry_type', 'debit')->sum('amount_paise');

        return [
            'transactions' => $transactions,
            'ledgerSummaries' => $ledgerSummaries,
            'totals' => [
                'credit_paise' => $totalCredit,
                'debit_paise' => $totalDebit,
                'net_paise' => $totalCredit - $totalDebit,
                'count' => $transactions->count(),
            ],
        ];
    }
}

