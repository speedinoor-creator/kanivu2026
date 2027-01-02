<?php

namespace App\Http\Controllers;

use App\Models\Ledger;
use App\Models\LedgerTransaction;
use App\Models\MonthlyCollection;
use App\Models\MonthlyDonor;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonthlyCollectionController extends Controller
{
    public function manage(Request $request): View
    {
        $month = $this->selectedMonth($request);
        $this->ensureMonthlyRows($month);

        return view('monthly-collection.manage', [
            'month' => $month,
            'donors' => MonthlyDonor::query()->orderByDesc('is_active')->orderBy('name')->get(),
            'collections' => MonthlyCollection::with('donor')
                ->where('collection_month', $month)
                ->whereIn('status', ['pending', 'collected'])
                ->orderBy('due_date')
                ->get(),
            'summary' => $this->summary($month),
        ]);
    }

    public function entry(Request $request): View
    {
        $month = $this->selectedMonth($request);
        $this->ensureMonthlyRows($month);

        return view('monthly-collection.entry', [
            'month' => $month,
            'collections' => MonthlyCollection::with('donor')
                ->where('collection_month', $month)
                ->whereIn('status', ['pending', 'collected'])
                ->orderBy('due_date')
                ->get(),
            'summary' => $this->summary($month),
        ]);
    }

    public function storeDonor(Request $request): RedirectResponse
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

    public function updateDonor(Request $request, MonthlyDonor $donor): RedirectResponse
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

    public function saveCollection(Request $request, MonthlyCollection $collection): RedirectResponse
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

        $paymentMode = $validated['payment_mode'] === 'bank' ? 'bank_transfer' : $validated['payment_mode'];

        DB::transaction(function () use ($request, $collection, $amountPaise, $validated, $paymentMode): void {
            $locked = MonthlyCollection::with('donor')->whereKey($collection->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'verified' && ! $request->user()?->isAdmin()) {
                abort(403, 'Approved monthly collections can only be edited by a Super Admin.');
            }

            $description = $validated['reference_note']
                ?: "Monthly Collection - {$locked->donor->name} ({$locked->collection_month})";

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

        return back()->with('status', 'Monthly collection saved.');
    }

    public function verify(Request $request, MonthlyCollection $collection): RedirectResponse
    {
        DB::transaction(function () use ($request, $collection): void {
            $locked = MonthlyCollection::with('donor')->whereKey($collection->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'collected') {
                abort(422, 'Only collected monthly entries can be verified.');
            }
            if ($locked->accounting_transaction_id !== null) {
                abort(422, 'This monthly collection is already posted to the ledger.');
            }

            $incomeLedger = Ledger::query()
                ->where('is_active', true)
                ->where(function ($query): void {
                    $query->where('slug', 'general-donation')->orWhere('type', 'income');
                })
                ->orderByRaw("CASE WHEN slug = 'general-donation' THEN 0 ELSE 1 END")
                ->first();
            if (! $incomeLedger) {
                abort(422, 'No active Income ledger is available for posting.');
            }

            $description = $locked->reference_note
                ?: "Monthly Collection - {$locked->donor->name} ({$locked->collection_month})";
            $transaction = LedgerTransaction::create([
                'ledger_id' => $incomeLedger->id,
                'transaction_date' => $locked->collected_date ?? now()->toDateString(),
                'entry_type' => 'credit',
                'amount_paise' => (int) ($locked->collected_amount_paise ?? $locked->expected_amount_paise),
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

    private function selectedMonth(Request $request): string
    {
        $month = $request->query('month');
        return is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)
            ? $month
            : now()->format('Y-m');
    }

    private function ensureMonthlyRows(string $month): void
    {
        foreach (MonthlyDonor::where('is_active', true)->get() as $donor) {
            MonthlyCollection::firstOrCreate(
                ['monthly_donor_id' => $donor->id, 'collection_month' => $month],
                [
                    'due_date' => $this->monthlyDueDate($month, $donor->collection_day),
                    'expected_amount_paise' => $donor->monthly_amount_paise,
                    'entry_type' => 'credit',
                    'status' => 'pending',
                ]
            );
        }
    }

    private function monthlyDueDate(string $month, int $collectionDay): string
    {
        [$year, $monthNumber] = array_map('intval', explode('-', $month));
        $lastDay = (int) date('t', strtotime(sprintf('%04d-%02d-01', $year, $monthNumber)));
        return sprintf('%04d-%02d-%02d', $year, $monthNumber, min($collectionDay, $lastDay));
    }

    private function summary(string $month): array
    {
        $collections = MonthlyCollection::where('collection_month', $month)->get();
        return [
            'expected_paise' => (int) $collections->sum('expected_amount_paise'),
            'collected_paise' => (int) $collections->sum(fn (MonthlyCollection $row): int => (int) ($row->collected_amount_paise ?? 0)),
            'pending_paise' => (int) $collections->where('status', 'pending')->sum('expected_amount_paise'),
            'verified_paise' => (int) $collections->where('status', 'verified')->sum(fn (MonthlyCollection $row): int => (int) ($row->collected_amount_paise ?? $row->expected_amount_paise)),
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
