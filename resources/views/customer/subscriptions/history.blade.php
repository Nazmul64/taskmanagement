@extends('customer.layouts.app')

@section('title', 'Subscription History')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Subscription & Payment History</h1>
            <p class="text-sm text-slate-500 mt-0.5">Track all your package purchases, verifications, and validity periods.</p>
        </div>
        <a href="{{ route('customer.subscriptions.index') }}"
           class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-sm transition self-start sm:self-auto">
            Browse Packages
        </a>
    </div>

    <!-- Subscriptions Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">My Subscriptions</h2>
        </div>

        @if($subscriptions->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">
                No subscription records yet. <a href="{{ route('customer.subscriptions.index') }}" class="text-indigo-600 font-semibold hover:underline">Buy your first package</a>.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Code / Package</th>
                            <th class="px-5 py-3">Amount</th>
                            <th class="px-5 py-3">Payment Details</th>
                            <th class="px-5 py-3">Validity</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($subscriptions as $sub)
                            @php
                                $badge = match($sub->status) {
                                    'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'expired' => 'bg-slate-100 text-slate-600 border-slate-200',
                                    'suspended', 'rejected', 'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                };
                                $latestPayment = $sub->payments->sortByDesc('id')->first();
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900">{{ $sub->plan?->name ?? 'Package' }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $sub->subscription_code }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-900">
                                    @if($sub->is_free_grant)
                                        <span class="text-indigo-600">Free Grant</span>
                                    @else
                                        ৳{{ number_format((float) $sub->purchase_amount, 2) }}
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    @if($latestPayment)
                                        <div><strong>{{ strtoupper($latestPayment->payment_method) }}</strong> • {{ $latestPayment->sender_number }}</div>
                                        <div class="font-mono text-slate-500">TrxID: {{ $latestPayment->transaction_id }}</div>
                                        @if($latestPayment->payment_proof)
                                            <a href="{{ str_starts_with($latestPayment->payment_proof, 'uploads/') ? asset($latestPayment->payment_proof) : asset('storage/'.$latestPayment->payment_proof) }}" target="_blank" class="text-indigo-600 hover:underline">View Proof</a>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600">
                                    @if($sub->activation_date && $sub->expiration_date)
                                        <div>{{ $sub->activation_date->format('d M Y') }} → {{ $sub->expiration_date->format('d M Y') }}</div>
                                        <div class="text-slate-400">{{ $sub->remaining_days }} days left</div>
                                    @else
                                        <span class="text-slate-400">Pending activation</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-full border text-xs font-semibold {{ $badge }}">
                                        {{ ucfirst($sub->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Subscription Events Timeline -->
    @if($events->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-900">Activity Timeline</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($events as $event)
                    <div class="px-5 py-3 flex items-center justify-between gap-4 text-sm">
                        <div>
                            <span class="font-semibold text-slate-800">{{ str_replace('_', ' ', ucfirst($event->event_type)) }}</span>
                            @if($event->plan)
                                <span class="text-slate-500">— {{ $event->plan->name }}</span>
                            @endif
                            @if($event->notes)
                                <p class="text-xs text-slate-500 mt-0.5">{{ $event->notes }}</p>
                            @endif
                        </div>
                        <span class="text-xs text-slate-400 shrink-0">{{ $event->created_at?->format('d M Y, h:i A') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
