@extends('layouts.public')

@section('title', $page->title . ' • KANIVU Charitable Trust')
@section('meta_description', $page->meta_description)

@section('content')
<section class="bg-gradient-to-br from-[#303b43] to-[#443840] text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if ($page->hero_badge)
            <span class="inline-block px-3 py-1 bg-coral-500 text-white text-[11px] font-bold uppercase tracking-widest rounded-[2px] mb-4">
                {{ $page->hero_badge }}
            </span>
        @endif
        <h1 class="font-display text-[clamp(1.9rem,8vw,3.75rem)] font-bold uppercase tracking-tight leading-tight [overflow-wrap:anywhere]">{{ $page->title }}</h1>
        <p class="text-white/80 mt-3 max-w-2xl text-sm sm:text-base">{{ $page->subtitle }}</p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid grid-cols-1 lg:grid-cols-12 gap-8">
    <div class="lg:col-span-5 space-y-6" data-animate="fade-left">
        <div class="bg-[#F5F5F5] p-7 space-y-4">
            <h2 class="font-display text-2xl font-bold uppercase text-[#2B2B2B]">Campus &amp; Office</h2>
            <div class="w-8 h-0.5 bg-coral-500"></div>
            <p class="text-sm text-slate-600 whitespace-pre-line">{{ $page->body }}</p>
            <div class="text-sm text-slate-700 space-y-1.5 pt-2 border-t border-slate-200">
                <p><span class="font-bold">Address:</span> {{ $page->extra_data['address'] ?? 'Kunnamkulam, Thrissur, Kerala' }}</p>
                <p><span class="font-bold">Phone:</span> {{ $page->extra_data['phone'] ?? '+91 94470 11001' }}</p>
                <p><span class="font-bold">Email:</span> {{ $page->extra_data['email'] ?? 'care@kanivutrust.org' }}</p>
            </div>
            @php
                $primaryPhone = trim(explode('/', $page->extra_data['phone'] ?? '+91 94470 11001')[0]);
                $phoneNumber = preg_replace('/[^+0-9]/', '', $primaryPhone);
            @endphp
            @if ($phoneNumber)
                <a href="tel:{{ $phoneNumber }}" class="inline-flex items-center justify-center bg-coral-500 px-5 py-3 text-sm font-bold text-white hover:bg-coral-600">
                    Call {{ $primaryPhone }}
                </a>
            @endif
        </div>

        <div class="bg-lavender-100 p-7 space-y-3">
            <h2 class="font-display text-2xl font-bold uppercase text-kanivu-900">Direct Bank &amp; UPI Donations</h2>
            <div class="w-8 h-0.5 bg-lavender-500"></div>
            <p class="text-xs text-slate-600">All contributions are recorded in our audited ledger system. Please share your reference number via the form for an official receipt.</p>
            <dl class="text-sm space-y-1.5 text-slate-800 pt-2">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Account Name</dt><dd class="font-bold text-right">{{ $page->extra_data['account_name'] ?? 'KANIVU CHARITABLE TRUST' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Bank</dt><dd class="font-semibold text-right">{{ $page->extra_data['bank_name'] ?? 'State Bank of India' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Account No</dt><dd class="font-mono font-bold text-right">{{ $page->extra_data['account_number'] ?? '' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">IFSC Code</dt><dd class="font-mono font-bold text-right">{{ $page->extra_data['ifsc'] ?? '' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">UPI ID</dt><dd class="font-mono font-bold text-kanivu-700 text-right">{{ $page->extra_data['upi_id'] ?? '' }}</dd></div>
            </dl>
        </div>
    </div>

    <div class="lg:col-span-7" data-animate="fade-right" data-delay="100">
        <div class="bg-white border border-slate-200 p-8 sm:p-10">
            <h2 class="font-display text-3xl font-bold uppercase text-[#2B2B2B] mb-2">Send an Inquiry or Sponsorship Request</h2>
            <p class="text-sm text-slate-500 mb-6">Your message is stored securely and reviewed by our Kunnamkulam trust office staff.</p>

            @if (session('status'))
                <div class="mb-5 bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-semibold text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('public.inquiries.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-bold uppercase text-slate-600 mb-1">Full Name *</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full bg-[#F5F5F5] border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-bold uppercase text-slate-600 mb-1">Phone / WhatsApp</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="w-full bg-[#F5F5F5] border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-xs font-bold uppercase text-slate-600 mb-1">Email Address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" class="w-full bg-[#F5F5F5] border border-slate-200 px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="inquiry_type" class="block text-xs font-bold uppercase text-slate-600 mb-1">Purpose *</label>
                        <select id="inquiry_type" name="inquiry_type" class="w-full bg-[#F5F5F5] border border-slate-200 px-3.5 py-2.5 text-sm">
                            @foreach ($inquiryTypes as $key => $label)
                                <option value="{{ $key }}" @selected(old('inquiry_type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="subject" class="block text-xs font-bold uppercase text-slate-600 mb-1">Subject *</label>
                    <input id="subject" name="subject" type="text" value="{{ old('subject') }}" required class="w-full bg-[#F5F5F5] border border-slate-200 px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="message" class="block text-xs font-bold uppercase text-slate-600 mb-1">Message *</label>
                    <textarea id="message" name="message" rows="4" required class="w-full bg-[#F5F5F5] border border-slate-200 px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
                </div>

                <button type="submit" class="px-8 py-3.5 bg-coral-500 hover:bg-coral-600 text-white font-bold text-xs uppercase tracking-wider rounded-[2px] transition">
                    Submit Inquiry
                </button>
            </form>
        </div>
    </div>
</section>
@endsection
