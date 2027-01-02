@extends('layouts.portal', ['portalPage' => 'monthly-entry'])

@section('title', 'Monthly Collection - Collection Entry • KANIVU Trust')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5"><h1 class="text-xl font-extrabold text-slate-900">Monthly Collection — Collection Entry</h1><p class="text-sm text-slate-500">Record monthly collections and payment details.</p></div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-4"><p class="text-xs font-bold uppercase text-slate-500">Expected</p><p class="text-xl font-extrabold text-slate-900 mt-1">{{ \App\Support\Money::format($summary['expected_paise']) }}</p></div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4"><p class="text-xs font-bold uppercase text-emerald-700">Collected</p><p class="text-xl font-extrabold text-emerald-800 mt-1">{{ \App\Support\Money::format($summary['collected_paise']) }}</p></div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4"><p class="text-xs font-bold uppercase text-amber-700">Pending</p><p class="text-xl font-extrabold text-amber-800 mt-1">{{ \App\Support\Money::format($summary['pending_paise']) }}</p></div>
        <div class="bg-white rounded-2xl border border-kanivu-200 p-4"><p class="text-xs font-bold uppercase text-kanivu-700">Verified / Posted</p><p class="text-xl font-extrabold text-kanivu-900 mt-1">{{ \App\Support\Money::format($summary['verified_paise']) }}</p></div>
    </div>

    <form method="GET" action="{{ route('monthly.entry') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex items-end gap-2">
        <div><label class="block text-xs font-bold text-slate-600 mb-1">Collection Month</label><input type="month" name="month" value="{{ $month }}" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm"></div>
        <button type="submit" class="py-2 px-4 rounded-xl bg-slate-900 text-white text-xs font-bold">View</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-extrabold text-slate-900">Monthly Collection List — {{ $month }}</h2></div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3 text-left">Donor</th><th class="px-4 py-3 text-left">Due / Collected</th><th class="px-4 py-3 text-right">Expected</th><th class="px-4 py-3 text-right">Collected</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right">Action</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse ($collections as $collection)
            @php $canEdit = auth()->user()->can('manage-monthly-entry') && ($collection->status !== 'verified' || auth()->user()->isAdmin()); @endphp
            <tr @if($canEdit) data-open-collection data-name="{{ e($collection->donor->name) }}" data-phone="{{ e($collection->donor->phone) }}" data-month="{{ $collection->collection_month }}" data-amount="{{ \App\Support\Money::toDecimal($collection->collected_amount_paise ?? $collection->expected_amount_paise) }}" data-date="{{ $collection->collected_date?->toDateString() ?: today()->toDateString() }}" data-payment="{{ in_array($collection->payment_mode, ['bank','bank_transfer'], true) ? 'bank' : ($collection->payment_mode ?: 'cash') }}" data-receipt="{{ e($collection->receipt_number) }}" data-note="{{ e($collection->reference_note ?: 'Monthly Collection - '.$collection->donor->name.' ('.$collection->collection_month.')') }}" data-action="{{ route('monthly.collections.save', $collection) }}" class="cursor-pointer hover:bg-slate-50" @endif>
                <td class="px-4 py-3"><div class="font-bold text-slate-900">{{ $collection->donor->name }}</div><div class="text-xs text-slate-500">{{ $collection->donor->phone ?: 'No phone' }}</div></td>
                <td class="px-4 py-3 text-xs"><div>Due {{ $collection->due_date->format('d M Y') }}</div>@if($collection->collected_date)<div class="text-slate-500">Collected {{ $collection->collected_date->format('d M Y') }}</div>@endif</td>
                <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\Money::format($collection->expected_amount_paise) }}</td>
                <td class="px-4 py-3 text-right font-bold text-emerald-700">{{ $collection->collected_amount_paise ? \App\Support\Money::format($collection->collected_amount_paise) : '—' }}</td>
                <td class="px-4 py-3 text-center"><span class="inline-flex rounded-full px-2 py-1 text-[10px] font-bold uppercase {{ $collection->status === 'verified' ? 'bg-emerald-100 text-emerald-700' : ($collection->status === 'collected' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700') }}">{{ $collection->status }}</span></td>
                <td class="px-4 py-3 text-right">@if($canEdit)<button type="button" data-open-collection data-name="{{ e($collection->donor->name) }}" data-phone="{{ e($collection->donor->phone) }}" data-month="{{ $collection->collection_month }}" data-amount="{{ \App\Support\Money::toDecimal($collection->collected_amount_paise ?? $collection->expected_amount_paise) }}" data-date="{{ $collection->collected_date?->toDateString() ?: today()->toDateString() }}" data-payment="{{ in_array($collection->payment_mode, ['bank','bank_transfer'], true) ? 'bank' : ($collection->payment_mode ?: 'cash') }}" data-receipt="{{ e($collection->receipt_number) }}" data-note="{{ e($collection->reference_note ?: 'Monthly Collection - '.$collection->donor->name.' ('.$collection->collection_month.')') }}" data-action="{{ route('monthly.collections.save', $collection) }}" class="text-xs font-bold text-kanivu-700">{{ $collection->status === 'pending' ? 'Collect' : 'Edit' }}</button>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No monthly collections found.</td></tr>
        @endforelse
        </tbody></table></div>
    </div>
</div>

<dialog id="monthly-collection-dialog" class="rounded-2xl w-[calc(100%-2rem)] max-w-lg p-0 backdrop:bg-slate-900/40">
    <form id="monthly-collection-form" method="POST" action="" class="p-5 space-y-3">
        @csrf
        <div class="flex items-center justify-between"><h2 class="font-extrabold text-slate-900">Monthly Collection Form</h2><button type="button" data-close-collection class="text-slate-500">Close</button></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-bold text-slate-600 mb-1">Donor Name</label><input id="monthly-collection-name" type="text" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm"></div><div><label class="block text-xs font-bold text-slate-600 mb-1">Phone</label><input id="monthly-collection-phone" type="text" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm"></div></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-bold text-slate-600 mb-1">Collection Month</label><input id="monthly-collection-month" type="text" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm"></div><div><label class="block text-xs font-bold text-slate-600 mb-1">Amount (₹) *</label><input id="monthly-collection-amount" type="text" name="collected_amount" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-bold text-slate-600 mb-1">Type</label><input type="text" value="Credit / Income" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm"></div><div><label class="block text-xs font-bold text-slate-600 mb-1">Date *</label><input id="monthly-collection-date" type="date" name="collected_date" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-bold text-slate-600 mb-1">Payment Mode *</label><select name="payment_mode" id="monthly-collection-payment" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="cash">Cash</option><option value="bank">Bank</option><option value="upi">UPI</option></select></div><div><label class="block text-xs font-bold text-slate-600 mb-1">Receipt Number</label><input id="monthly-collection-receipt" type="text" name="receipt_number" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div></div>
        <div><label class="block text-xs font-bold text-slate-600 mb-1">Notes / Particulars</label><textarea id="monthly-collection-note" name="reference_note" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea></div>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-kanivu-700 text-white text-sm font-bold">Save Collection</button>
    </form>
</dialog>

<script>
(() => {
    const dialog = document.getElementById('monthly-collection-dialog');
    const form = document.getElementById('monthly-collection-form');
    document.querySelectorAll('[data-open-collection]').forEach(b => b.addEventListener('click', e => { e.stopPropagation(); form.action = b.dataset.action; document.getElementById('monthly-collection-name').value = b.dataset.name || ''; document.getElementById('monthly-collection-phone').value = b.dataset.phone || ''; document.getElementById('monthly-collection-month').value = b.dataset.month || ''; document.getElementById('monthly-collection-amount').value = b.dataset.amount || ''; document.getElementById('monthly-collection-date').value = b.dataset.date || ''; document.getElementById('monthly-collection-payment').value = b.dataset.payment || 'cash'; document.getElementById('monthly-collection-receipt').value = b.dataset.receipt || ''; document.getElementById('monthly-collection-note').value = b.dataset.note || ''; dialog.showModal(); }));
    document.querySelectorAll('[data-close-collection]').forEach(b => b.addEventListener('click', () => dialog.close()));
})();
</script>
@endsection
