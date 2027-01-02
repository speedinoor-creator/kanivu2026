<?php

namespace App\Http\Controllers;

use App\Models\Ledger;
use App\Models\LedgerTransaction;
use App\Services\AccountingReportService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingController extends Controller
{
    public function index(Request $request, AccountingReportService $reportService): View
    {
        $filters = $this->extractFilters($request);
        $statement = $reportService->buildStatement($filters);
        $ledgers = Ledger::query()->orderBy('code')->get();
        return view('accounting.index', [
            'filters' => $filters,
            'ledgers' => $ledgers,
            'transactions' => $statement['transactions'],
            'ledgerSummaries' => $statement['ledgerSummaries'],
            'totals' => $statement['totals'],
            'entryTypes' => LedgerTransaction::ENTRY_TYPES,
            'paymentModes' => LedgerTransaction::PAYMENT_MODES,
            'ledgerTypes' => Ledger::TYPES,
            'monthlyMonth' => now()->format('Y-m'),
            'monthlyDonors' => collect(),
            'monthlyCollections' => collect(),
            'monthlySummary' => [
                'expected_paise' => 0,
                'collected_paise' => 0,
                'pending_paise' => 0,
                'verified_paise' => 0,
            ],
        ]);
    }

    public function storeLedger(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'alpha_num', 'unique:ledgers,code'],
            'type' => ['required', 'in:' . implode(',', array_keys(Ledger::TYPES))],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $slug = Str::slug($validated['name']);
        if (Ledger::where('slug', $slug)->exists()) {
            $slug .= '-' . strtolower($validated['code']);
        }

        Ledger::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'code' => strtoupper($validated['code']),
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Ledger "' . $validated['name'] . '" created.');
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ledger_id' => ['required', 'exists:ledgers,id'],
            'transaction_date' => ['required', 'date'],
            'entry_type' => ['required', 'in:credit,debit'],
            'amount_rupees' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'payment_mode' => ['required', 'in:' . implode(',', array_keys(LedgerTransaction::PAYMENT_MODES))],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'party_name' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1000'],
            'voucher_number' => ['nullable', 'string', 'max:50', 'unique:ledger_transactions,voucher_number'],
        ]);

        $amountPaise = Money::toPaise($validated['amount_rupees']);
        if ($amountPaise <= 0) {
            return back()->withInput()->withErrors(['amount_rupees' => 'Amount must be greater than ₹0.00.']);
        }

        $voucherNumber = ! empty($validated['voucher_number'])
            ? strtoupper(trim($validated['voucher_number']))
            : $this->generateVoucherNumber();

        LedgerTransaction::create([
            'ledger_id' => $validated['ledger_id'],
            'transaction_date' => $validated['transaction_date'],
            'entry_type' => $validated['entry_type'],
            'amount_paise' => $amountPaise,
            'payment_mode' => $validated['payment_mode'],
            'reference_number' => $validated['reference_number'] ?? null,
            'party_name' => $validated['party_name'] ?? null,
            'description' => $validated['description'],
            'voucher_number' => $voucherNumber,
            'recorded_by' => $request->user()?->id,
        ]);

        return back()->with('status', "Transaction recorded under voucher {$voucherNumber}.");
    }

    public function destroyTransaction(LedgerTransaction $transaction): RedirectResponse
    {
        $voucher = $transaction->voucher_number ?? ('#' . $transaction->id);
        $transaction->delete();

        return back()->with('status', "Transaction {$voucher} deleted.");
    }

    public function exportCsv(Request $request, AccountingReportService $reportService): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $statement = $reportService->buildStatement($filters);
        $filename = 'kanivu-audit-statement-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($statement): void {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Voucher No',
                'Date',
                'Ledger Code',
                'Ledger Name',
                'Entry Type',
                'Credit (INR)',
                'Debit (INR)',
                'Payment Mode',
                'Reference No',
                'Party / Donor / Vendor',
                'Description',
                'Recorded By',
            ]);

            foreach ($statement['transactions'] as $tx) {
                $decimal = Money::toDecimal((int) $tx->amount_paise);
                fputcsv($handle, [
                    $tx->voucher_number ?? '',
                    $tx->transaction_date->format('Y-m-d'),
                    $tx->ledger?->code ?? '',
                    $tx->ledger?->name ?? '',
                    strtoupper($tx->entry_type),
                    $tx->entry_type === 'credit' ? $decimal : '0.00',
                    $tx->entry_type === 'debit' ? $decimal : '0.00',
                    $tx->paymentModeLabel(),
                    $tx->reference_number ?? '',
                    $tx->party_name ?? '',
                    $tx->description ?? '',
                    $tx->recorder?->name ?? '',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                'TOTALS',
                '',
                '',
                '',
                '',
                Money::toDecimal($statement['totals']['credit_paise']),
                Money::toDecimal($statement['totals']['debit_paise']),
                'NET BALANCE',
                Money::toDecimal($statement['totals']['net_paise']),
                '',
                '',
                '',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printStatement(Request $request, AccountingReportService $reportService): View
    {
        $filters = $this->extractFilters($request);
        $statement = $reportService->buildStatement($filters);
        $selectedLedger = ! empty($filters['ledger_id'])
            ? Ledger::find((int) $filters['ledger_id'])
            : null;

        return view('accounting.print', [
            'filters' => $filters,
            'selectedLedger' => $selectedLedger,
            'transactions' => $statement['transactions'],
            'ledgerSummaries' => $statement['ledgerSummaries'],
            'totals' => $statement['totals'],
        ]);
    }

    private function extractFilters(Request $request): array
    {
        return [
            'from' => $request->query('from', now()->startOfMonth()->toDateString()),
            'to' => $request->query('to', now()->toDateString()),
            'ledger_id' => $request->query('ledger_id'),
            'entry_type' => $request->query('entry_type'),
            'payment_mode' => $request->query('payment_mode'),
        ];
    }

    private function generateVoucherNumber(): string
    {
        $prefix = 'KNV-' . now()->format('Y') . '-';
        $nextSeq = (LedgerTransaction::max('id') ?? 0) + 1;

        do {
            $candidate = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (LedgerTransaction::where('voucher_number', $candidate)->exists());

        return $candidate;
    }
}

