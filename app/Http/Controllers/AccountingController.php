<?php

namespace App\Http\Controllers;

use App\Models\Ledger;
use App\Models\LedgerTransaction;
use App\Models\MonthlyCollection;
use App\Models\MonthlyDonor;
use App\Services\AccountingReportService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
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
        $monthlyMonth = $request->query('month');
        if (! is_string($monthlyMonth) || ! preg_match('/^\d{4}-\d{2}$/', $monthlyMonth)) {
            $monthlyMonth = now()->format('Y-m');
        }

        $monthlyDonors = MonthlyDonor::query()->orderByDesc('is_active')->orderBy('name')->get();
        foreach (MonthlyDonor::where('is_active', true)->get() as $donor) {
            $dueDate = $this->monthlyDueDate($monthlyMonth, $donor->collection_day);
            MonthlyCollection::firstOrCreate(
                [
                    'monthly_donor_id' => $donor->id,
                    'collection_month' => $monthlyMonth,
                ],
                [
                    'due_date' => $dueDate,
                    'expected_amount_paise' => $donor->monthly_amount_paise,
                    'entry_type' => 'credit',
                    'status' => 'pending',
                ]
            );
        }

        $monthlyCollections = MonthlyCollection::with('donor')
            ->where('collection_month', $monthlyMonth)
            ->orderBy('due_date')
            ->get();
        $expectedPaise = $monthlyCollections->sum('expected_amount_paise');
        $collectedPaise = $monthlyCollections->sum(fn (MonthlyCollection $collection): int => (int) ($collection->collected_amount_paise ?? 0));
        $pendingPaise = $monthlyCollections->where('status', 'pending')
            ->sum('expected_amount_paise');
        $verifiedPaise = $monthlyCollections->where('status', 'verified')
            ->sum(fn (MonthlyCollection $collection): int => (int) ($collection->collected_amount_paise ?? $collection->expected_amount_paise));

        return view('accounting.index', [
            'filters' => $filters,
            'ledgers' => $ledgers,
            'transactions' => $statement['transactions'],
            'ledgerSummaries' => $statement['ledgerSummaries'],
            'totals' => $statement['totals'],
            'entryTypes' => LedgerTransaction::ENTRY_TYPES,
            'paymentModes' => LedgerTransaction::PAYMENT_MODES,
            'ledgerTypes' => Ledger::TYPES,
            'monthlyMonth' => $monthlyMonth,
            'monthlyDonors' => $monthlyDonors,
            'monthlyCollections' => $monthlyCollections,
            'monthlySummary' => [
                'expected_paise' => (int) $expectedPaise,
                'collected_paise' => (int) $collectedPaise,
                'pending_paise' => (int) $pendingPaise,
                'verified_paise' => (int) $verifiedPaise,
            ],
        ]);
    }

    public function storeMonthlyDonor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'monthly_amount' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'collection_day' => ['required', 'integer', 'between:1,31'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $amountPaise = Money::toPaise($validated['monthly_amount']);
        if ($amountPaise <= 0) {
            return back()->withInput()->withErrors(['monthly_amount' => 'Monthly amount must be greater than ₹0.00.']);
        }

        MonthlyDonor::create([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'monthly_amount_paise' => $amountPaise,
            'collection_day' => $validated['collection_day'],
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('status', 'Monthly collection donor added.');
    }

    public function updateMonthlyDonor(Request $request, MonthlyDonor $donor): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'monthly_amount' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'collection_day' => ['required', 'integer', 'between:1,31'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $amountPaise = Money::toPaise($validated['monthly_amount']);
        if ($amountPaise <= 0) {
            return back()->withInput()->withErrors(['monthly_amount' => 'Monthly amount must be greater than ₹0.00.']);
        }

        DB::transaction(function () use ($request, $donor, $validated, $amountPaise): void {
            $donor->update([
                'name' => trim($validated['name']),
                'phone' => $validated['phone'] ?? null,
                'monthly_amount_paise' => $amountPaise,
                'collection_day' => $validated['collection_day'],
                'notes' => $validated['notes'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            foreach ($donor->collections()->where('status', 'pending')->get() as $collection) {
                $collection->update([
                    'due_date' => $this->monthlyDueDate($collection->collection_month, $donor->collection_day),
                    'expected_amount_paise' => $amountPaise,
                    'reference_note' => "Monthly Collection - {$donor->name} ({$collection->collection_month})",
                ]);
            }
        });

        return back()->with('status', 'Monthly collection donor updated.');
    }

    public function saveMonthlyCollection(Request $request, MonthlyCollection $collection): RedirectResponse
    {
        if ($collection->status === 'verified' && ! $request->user()?->isAdmin()) {
            abort(403, 'Approved monthly collections can only be edited by a Super Admin.');
        }

        $validated = $request->validate([
            'collected_amount' => ['required', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'collected_date' => ['required', 'date'],
            'payment_mode' => ['required', 'in:cash,bank,upi'],
            'receipt_number' => ['nullable', 'string', 'max:100'],
            'reference_note' => ['nullable', 'string', 'max:255'],
        ]);

        $amountPaise = Money::toPaise($validated['collected_amount']);
        if ($amountPaise <= 0) {
            return back()->withInput()->withErrors(['collected_amount' => 'Collected amount must be greater than ₹0.00.']);
        }

        $paymentMode = $validated['payment_mode'] === 'bank'
            ? 'bank_transfer'
            : $validated['payment_mode'];
        $description = $validated['reference_note']
            ?: "Monthly Collection - {$collection->donor->name} ({$collection->collection_month})";

        DB::transaction(function () use ($request, $collection, $amountPaise, $validated, $paymentMode, $description): void {
            $locked = MonthlyCollection::whereKey($collection->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'verified' && ! $request->user()?->isAdmin()) {
                abort(403, 'Approved monthly collections can only be edited by a Super Admin.');
            }

            $locked->update([
                'collected_amount_paise' => $amountPaise,
                'collected_date' => $validated['collected_date'],
                'entry_type' => 'credit',
                'payment_mode' => $paymentMode,
                'receipt_number' => $validated['receipt_number'] ?? null,
                'reference_note' => $description,
                'status' => $locked->status === 'verified' ? 'verified' : 'collected',
                'collected_by' => $request->user()?->id,
            ]);

            if ($locked->status === 'verified' && $locked->accounting_transaction_id) {
                LedgerTransaction::whereKey($locked->accounting_transaction_id)->update([
                    'transaction_date' => $validated['collected_date'],
                    'entry_type' => 'credit',
                    'amount_paise' => $amountPaise,
                    'payment_mode' => $paymentMode,
                    'reference_number' => $validated['receipt_number'] ?? null,
                    'party_name' => $locked->donor->name,
                    'description' => $description,
                ]);
            }
        });

        return back()->with('status', $collection->fresh()->status === 'verified'
            ? 'Approved monthly collection and linked ledger transaction updated.'
            : 'Monthly collection saved.');
    }

    public function verifyMonthlyCollection(Request $request, MonthlyCollection $collection): RedirectResponse
    {
        DB::transaction(function () use ($request, $collection): void {
            $locked = MonthlyCollection::with('donor')
                ->whereKey($collection->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'collected') {
                abort(422, 'Only collected monthly entries can be verified.');
            }
            if ($locked->accounting_transaction_id !== null) {
                abort(422, 'This monthly collection is already posted to the ledger.');
            }

            $incomeLedger = Ledger::query()
                ->where('is_active', true)
                ->where(function ($query): void {
                    $query->where('slug', 'general-donation')
                        ->orWhere('type', 'income');
                })
                ->orderByRaw("CASE WHEN slug = 'general-donation' THEN 0 ELSE 1 END")
                ->first();

            if (! $incomeLedger) {
                abort(422, 'No active Income ledger is available for posting.');
            }

            $amountPaise = (int) ($locked->collected_amount_paise ?? $locked->expected_amount_paise);
            $description = $locked->reference_note
                ?: "Monthly Collection - {$locked->donor->name} ({$locked->collection_month})";

            $transaction = LedgerTransaction::create([
                'ledger_id' => $incomeLedger->id,
                'transaction_date' => $locked->collected_date ?? now()->toDateString(),
                'entry_type' => 'credit',
                'amount_paise' => $amountPaise,
                'payment_mode' => $locked->payment_mode ?: 'cash',
                'reference_number' => $locked->receipt_number,
                'party_name' => $locked->donor->name,
                'description' => $description,
                'voucher_number' => $this->generateVoucherNumber(),
                'recorded_by' => $request->user()?->id,
            ]);

            $locked->update([
                'status' => 'verified',
                'verified_by' => $request->user()?->id,
                'verified_at' => now(),
                'accounting_transaction_id' => $transaction->id,
            ]);
        });

        return back()->with('status', 'Monthly collection verified and posted to the ledger.');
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

    private function monthlyDueDate(string $month, int $collectionDay): string
    {
        [$year, $monthNumber] = array_map('intval', explode('-', $month));
        $lastDay = (int) date('t', strtotime(sprintf('%04d-%02d-01', $year, $monthNumber)));
        $day = min($collectionDay, $lastDay);

        return sprintf('%04d-%02d-%02d', $year, $monthNumber, $day);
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

