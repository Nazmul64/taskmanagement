@extends('customer.layouts.app')

@section('title', 'Referral & Commission')

@section('content')
    @php
        $shareText = urlencode("Join {$siteSettings->website_name} using my referral link and start earning: {$links['web_link']}");
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data='.urlencode($links['web_link']);
    @endphp

    <div>
        <h1 class="text-2xl font-bold text-slate-900">Referral & Multi-Level Commission</h1>
        <p class="text-sm text-slate-500 mt-0.5">Share your unique referral link. Earn commissions automatically when your referred members purchase verified subscription packages.</p>
    </div>

    <!-- Referral Code, Link, Share Buttons & QR Code -->
    <div class="bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 rounded-2xl p-6 text-white shadow-sm grid grid-cols-1 lg:grid-cols-4 gap-6 items-center">
        <div class="lg:col-span-3 space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">My Unique Referral Code</span>
                <span id="refCodeVal" class="px-3.5 py-1 rounded-lg bg-white text-indigo-800 font-mono font-extrabold text-sm tracking-wider">
                    {{ $links['code'] }}
                </span>
                <button type="button" onclick="copyText('{{ $links['code'] }}', 'Referral code copied!')"
                        class="px-3 py-1 rounded-lg bg-white/20 hover:bg-white/30 text-xs font-semibold transition">
                    Copy Code
                </button>
            </div>

            <div class="bg-white/10 border border-white/20 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs sm:text-sm font-mono truncate">{{ $links['web_link'] }}</div>
                <button type="button" onclick="copyText('{{ $links['web_link'] }}', 'Referral link copied!')"
                        class="px-4 py-2 rounded-lg bg-white text-indigo-700 text-xs font-bold hover:bg-indigo-50 shrink-0 transition">
                    Copy Referral Link
                </button>
            </div>

            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                <a href="https://wa.me/?text={{ $shareText }}" target="_blank" rel="noopener"
                   class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white transition">WhatsApp</a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($links['web_link']) }}" target="_blank" rel="noopener"
                   class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white transition">Facebook</a>
                <a href="https://t.me/share/url?url={{ urlencode($links['web_link']) }}&text={{ urlencode('Join and earn!') }}" target="_blank" rel="noopener"
                   class="px-3 py-1.5 rounded-lg bg-sky-500 hover:bg-sky-600 text-white transition">Telegram</a>
                <a href="sms:?body={{ $shareText }}"
                   class="px-3 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-white transition">SMS</a>
            </div>
        </div>

        <div class="flex flex-col items-center justify-center bg-white rounded-2xl p-3 text-slate-800 shadow">
            <img src="{{ $qrUrl }}" alt="Referral QR Code" class="w-32 h-32">
            <span class="text-[11px] font-semibold text-slate-500 mt-1.5">Scan to Register</span>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Direct Referrals (Level 1)</div>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1">{{ count($network[1] ?? []) }}</div>
            <div class="text-xs text-slate-400 mt-1">Total Network: {{ $totalNetwork }} members</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Referral Earnings Balance</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">৳{{ number_format((float) $user->referral_balance, 2) }}</div>
            <div class="text-xs text-slate-400 mt-1">Total Approved: ৳{{ number_format($approvedCommission, 2) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Pending Commission</div>
            <div class="text-2xl font-extrabold text-amber-600 mt-1">৳{{ number_format($pendingCommission, 2) }}</div>
            <div class="text-xs text-slate-400 mt-1">Awaiting Admin verification</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="text-xs text-slate-500">Network Package Purchases</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalPurchases }}</div>
            <div class="text-xs text-slate-400 mt-1">Commission applies on verified purchases only</div>
        </div>
    </div>

    <!-- Active Commission Levels -->
    @if($levels->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <h2 class="font-bold text-slate-900 text-sm mb-3">Active Commission Levels</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach($levels as $lvl)
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-indigo-700">Level {{ $lvl->level_number }}</div>
                            <div class="text-xs text-slate-600">{{ $lvl->level_name }}</div>
                        </div>
                        <div class="text-lg font-extrabold text-emerald-600">
                            {{ $lvl->commission_type === 'percentage' ? rtrim(rtrim(number_format((float) $lvl->commission_value, 2), '0'), '.').'%' : '৳'.number_format((float) $lvl->commission_value, 0) }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Visual Binary / Hierarchical Referral Tree (With Profile Pictures) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-slate-900">My Referral Tree (Visual Network & Commissions)</h2>
                <p class="text-xs text-slate-500">Only your own referral network & commissions are visible here. Each node shows the member's profile photo and your earned commission.</p>
            </div>
            <a href="{{ route('customer.profile.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline shrink-0">
                Change My Profile Photo →
            </a>
        </div>
        <div class="p-6 overflow-x-auto bg-slate-50/60">
            <style>
                .ref-tree ul { padding-top: 22px; position: relative; display: flex; justify-content: center; gap: 12px; }
                .ref-tree li { text-align: center; list-style-type: none; position: relative; padding: 22px 6px 0 6px; }
                .ref-tree li::before, .ref-tree li::after { content: ''; position: absolute; top: 0; right: 50%; border-top: 2px solid #94a3b8; width: 50%; height: 22px; }
                .ref-tree li::after { right: auto; left: 50%; border-left: 2px solid #94a3b8; }
                .ref-tree li:only-child::after, .ref-tree li:only-child::before { display: none; }
                .ref-tree li:only-child { padding-top: 0; }
                .ref-tree li:first-child::before, .ref-tree li:last-child::after { border: 0 none; }
                .ref-tree li:last-child::before { border-right: 2px solid #94a3b8; border-radius: 0 6px 0 0; }
                .ref-tree li:first-child::after { border-radius: 6px 0 0 0; }
                .ref-tree ul ul::before { content: ''; position: absolute; top: 0; left: 50%; border-left: 2px solid #94a3b8; width: 0; height: 22px; }
            </style>
            <div class="ref-tree min-w-max flex justify-center">
                <ul>
                    @include('customer.referral._tree_node', ['node' => $tree])
                </ul>
            </div>
        </div>
    </div>

    <!-- Multi-Level Referral Network -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">My Referral Network (Privacy-Safe View)</h2>
        </div>
        <div class="p-5 space-y-5">
            @foreach($network as $lvlNum => $members)
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-sm font-bold text-indigo-700">Level {{ $lvlNum }} ({{ count($members) }} members)</h3>
                    </div>
                    @if(empty($members))
                        <div class="text-xs text-slate-400 bg-slate-50 rounded-xl p-3">No members in Level {{ $lvlNum }} yet.</div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($members as $m)
                                <div class="rounded-xl border border-slate-200 p-3.5 text-xs space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-slate-900">{{ $m['display_name'] }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $m['subscription_status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $m['active_package'] ?: 'Free Trial' }}
                                        </span>
                                    </div>
                                    <div class="text-slate-500">Joined: {{ \Carbon\Carbon::parse($m['registered_at'])->format('d M Y') }}</div>
                                    <div class="text-slate-500">Verified Purchases: <strong>{{ $m['verified_purchases'] }}</strong></div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Commission History -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-bold text-slate-900">Commission History</h2>
        </div>
        @if($commissions->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">No referral commissions earned yet. Share your link to start building your network!</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Code / Date</th>
                            <th class="px-5 py-3">Referred Member & Package</th>
                            <th class="px-5 py-3">Level & Rate</th>
                            <th class="px-5 py-3 text-right">Commission</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($commissions as $c)
                            <tr>
                                <td class="px-5 py-3 text-xs">
                                    <div class="font-mono font-semibold text-slate-800">{{ $c->commission_code }}</div>
                                    <div class="text-slate-400">{{ $c->created_at->format('d M Y, h:i A') }}</div>
                                </td>
                                <td class="px-5 py-3 text-xs">
                                    <div class="font-semibold text-slate-900">{{ $c->referredUser?->name ? explode(' ', trim($c->referredUser->name))[0] : 'Member' }}</div>
                                    <div class="text-slate-500">{{ $c->plan?->name ?? 'Package' }} (৳{{ number_format((float) $c->purchase_amount, 0) }})</div>
                                </td>
                                <td class="px-5 py-3 text-xs">
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">Level {{ $c->level_number }}</span>
                                    <span class="text-slate-500 ml-1">{{ $c->commission_type === 'percentage' ? $c->commission_rate.'%' : '৳'.$c->commission_rate }}</span>
                                </td>
                                <td class="px-5 py-3 text-right font-bold text-emerald-600">+৳{{ number_format((float) $c->commission_amount, 2) }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $c->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($c->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                        {{ ucfirst($c->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($commissions->hasPages())
                <div class="px-5 py-4 border-t border-slate-100">{{ $commissions->links() }}</div>
            @endif
        @endif
    </div>
@endsection

@push('scripts')
<script>
function copyText(text, msg) {
    navigator.clipboard.writeText(text).then(() => alert(msg));
}
</script>
@endpush
