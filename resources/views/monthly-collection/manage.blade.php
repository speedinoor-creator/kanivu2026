@extends('layouts.portal', ['portalPage' => 'monthly-manage'])

@section('title', 'Monthly Collection - Manage & Approvals • KANIVU Trust')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div><h1 class="text-xl font-extrabold text-slate-900">Monthly Collection — Manage &amp; Approvals</h1><p class="text-sm text-slate-500">Recurring donors and monthly ledger verification.</p></div>
        @can('manage-monthly-manage')
            <button type="button" data-open-donor class="py-2.5 px-4 rounded-xl bg-kanivu-700 text-white text-xs font-bold">+ Add Monthly Collection</button>
        @endcan
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-4"><p class="text-xs font-bold uppercase text-slate-500">Expected</p><p class="text-xl font-extrabold text-slate-900 mt-1">{{ \App\Support\Money::format($summary['expected_paise']) }}</p></div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4"><p class="text-xs font-bold uppercase text-emerald-700">Collected</p><p class="text-xl font-extrabold text-emerald-800 mt-1">{{ \App\Support\Money::format($summary['collected_paise']) }}</p></div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4"><p class="text-xs font-bold uppercase text-amber-700">Pending</p><p class="text-xl font-extrabold text-amber-800 mt-1">{{ \App\Support\Money::format($summary['pending_paise']) }}</p></div>
        <div class="bg-white rounded-2xl border border-kanivu-200 p-4"><p class="text-xs font-bold uppercase text-kanivu-700">Verified / Posted</p><p class="text-xl font-extrabold text-kanivu-900 mt-1">{{ \App\Support\Money::format($summary['verified_paise']) }}</p></div>
    </div>

    <form method="GET" action="{{ route('monthly.manage') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex items-end gap-2">
        <div><label class="block text-xs font-bold text-slate-600 mb-1">Collection Month</label><input type="month" name="month" value="{{ $month }}" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm"></div>
        <button type="submit" class="py-2 px-4 rounded-xl bg-slate-900 text-white text-xs font-bold">View</button>
    </form>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-4 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-extrabold text-slate-900">Recurring Monthly Donors</h2></div>
            <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3 text-left">Donor</th><th class="px-4 py-3 text-right">Amount / Day</th><th class="px-4 py-3 text-right">Edit</th></tr></thead><tbody class="divide-y divide-slate-100">
            @if ($donors->isEmpty())
                <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">No monthly donors added.</td></tr>
            @else
                @foreach ($donors as $donor)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-bold {{ $donor->is_active ? 'text-slate-900' : 'text-slate-400' }}">{{ $donor->name }}</div>
                        <div class="text-xs text-slate-500">{{ $donor->phone ?: 'No phone' }} · {{ $donor->is_active ? 'Active' : 'Inactive' }}</div>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="font-bold">{{ \App\Support\Money::format($donor->monthly_amount_paise) }}</div>
                        <div class="text-xs text-slate-500">Day {{ $donor->collection_day }}</div>
                    </td>
                    <td class="px-4 py-3 text-right">
                        @can('manage-monthly-manage')
                            <button type="button" data-edit-donor data-name="{{ e($donor->name) }}" data-phone="{{ e($donor->phone) }}" data-amount="{{ \App\Support\Money::toDecimal($donor->monthly_amount_paise) }}" data-day="{{ $donor->collection_day }}" data-notes="{{ e($donor->notes) }}" data-active="{{ $donor->is_active ? '1' : '0' }}" data-action="{{ route('monthly.donors.update', $donor) }}" class="text-xs font-bold text-kanivu-700">Edit</button>
                        @endcan
                    </td>
                </tr>
                @endforeach
            @endif
            </tbody></table></div>
        </div>

        <div class="xl:col-span-8 bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-extrabold text-slate-900">Monthly Collections — {{ $month }}</h2></div>
            <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3 text-left">Donor</th><th class="px-4 py-3 text-right">Expected</th><th class="px-4 py-3 text-right">Collected</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right">Action</th></tr></thead><tbody class="divide-y divide-slate-100">
            @if ($collections->isEmpty())
                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No collections found.</td></tr>
            @else
                @foreach ($collections as $collection)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-bold text-slate-900">{{ $collection->donor->name }}</div>
                        <div class="text-xs text-slate-500">Due {{ $collection->due_date->format('d M Y') }}</div>
                    </td>
                    <td class="px-4 py-3 text-right">{{ \App\Support\Money::format($collection->expected_amount_paise) }}</td>
                    <td class="px-4 py-3 text-right font-bold text-emerald-700">{{ $collection->collected_amount_paise ? \App\Support\Money::format($collection->collected_amount_paise) : '—' }}</td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex rounded-full px-2 py-1 text-[10px] font-bold uppercase {{ $collection->status === 'verified' ? 'bg-emerald-100 text-emerald-700' : ($collection->status === 'collected' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700') }}">{{ $collection->status }}</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if ($collection->status === 'collected')
                            @can('manage-monthly-manage')
                                <form method="POST" action="{{ route('monthly.collections.verify', $collection) }}" onsubmit="return confirm('Verify this collection and post it to the ledger?')" class="inline">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold text-emerald-700">Verify &amp; Post</button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
                @endforeach
            @endif
            </tbody></table></div>
        </div>
    </div>
</div>

<dialog id="monthly-donor-dialog" class="rounded-2xl w-[calc(100%-2rem)] max-w-lg p-0 backdrop:bg-slate-900/40">
    <form id="monthly-donor-form" method="POST" action="{{ route('monthly.donors.store') }}" class="p-5 space-y-3">
        @csrf<input type="hidden" id="monthly-donor-method" name="_method" value="POST">
        <div class="flex items-center justify-between"><h2 id="monthly-donor-title" class="font-extrabold text-slate-900">Add Monthly Collection</h2><button type="button" data-close-donor class="text-slate-500">Close</button></div>
        <div><label class="block text-xs font-bold text-slate-600 mb-1">Name *</label><input id="monthly-donor-name" type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="block text-xs font-bold text-slate-600 mb-1">Phone</label><input id="monthly-donor-phone" type="text" name="phone" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div><div><label class="block text-xs font-bold text-slate-600 mb-1">Monthly Amount (₹) *</label><input id="monthly-donor-amount" type="text" name="monthly_amount" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div></div>
        <div><label class="block text-xs font-bold text-slate-600 mb-1">Due Day (1–31) *</label><input id="monthly-donor-day" type="number" name="collection_day" min="1" max="31" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></div>
        <div><label class="block text-xs font-bold text-slate-600 mb-1">Notes</label><textarea id="monthly-donor-notes" name="notes" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea></div>
        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700"><input id="monthly-donor-active" type="checkbox" name="is_active" value="1" checked> Active</label>
        <button type="submit" class="w-full py-2.5 rounded-xl bg-kanivu-700 text-white text-sm font-bold">Save Monthly Donor</button>
    </form>
</dialog>

<script>
(() => {
    const dialog = document.getElementById('monthly-donor-dialog');
    const form = document.getElementById('monthly-donor-form');
    document.querySelectorAll('[data-open-donor]').forEach(b => b.addEventListener('click', () => { form.action = "{{ route('monthly.donors.store') }}"; document.getElementById('monthly-donor-method').value = 'POST'; document.getElementById('monthly-donor-title').textContent = 'Add Monthly Collection'; form.reset(); document.getElementById('monthly-donor-active').checked = true; dialog.showModal(); }));
    document.querySelectorAll('[data-edit-donor]').forEach(b => b.addEventListener('click', () => { form.action = b.dataset.action; document.getElementById('monthly-donor-method').value = 'PATCH'; document.getElementById('monthly-donor-title').textContent = 'Edit Monthly Collection'; document.getElementById('monthly-donor-name').value = b.dataset.name || ''; document.getElementById('monthly-donor-phone').value = b.dataset.phone || ''; document.getElementById('monthly-donor-amount').value = b.dataset.amount || ''; document.getElementById('monthly-donor-day').value = b.dataset.day || '1'; document.getElementById('monthly-donor-notes').value = b.dataset.notes || ''; document.getElementById('monthly-donor-active').checked = b.dataset.active === '1'; dialog.showModal(); }));
    document.querySelectorAll('[data-close-donor]').forEach(b => b.addEventListener('click', () => dialog.close()));
})();
</script>
@endsection
