@extends('customer.layouts.app')

@section('title', 'Leaderboard')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">🏆 All-Time Rankings</div>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Leaderboard</h1>
        </div>
        <a href="{{ route('customer.leaderboard.index', ['tab' => $tab]) }}"
           class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 self-start sm:self-auto">
            ↻ Refresh
        </a>
    </div>

    <!-- Tabs -->
    <div class="grid grid-cols-3 bg-slate-100 p-1 rounded-xl gap-1">
        <a href="{{ route('customer.leaderboard.index', ['tab' => 'freelancers']) }}"
           class="py-2.5 text-center rounded-lg text-sm font-semibold transition {{ $tab === 'freelancers' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
            📈 Top Freelancers
        </a>
        <a href="{{ route('customer.leaderboard.index', ['tab' => 'clients']) }}"
           class="py-2.5 text-center rounded-lg text-sm font-semibold transition {{ $tab === 'clients' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
            💼 Top Clients
        </a>
        <a href="{{ route('customer.leaderboard.index', ['tab' => 'referrers']) }}"
           class="py-2.5 text-center rounded-lg text-sm font-semibold transition {{ $tab === 'referrers' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
            🤝 Top Referrers
        </a>
    </div>

    <!-- Rankings Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-6 py-3.5 w-24">Rank</th>
                    <th class="px-6 py-3.5">User</th>
                    <th class="px-6 py-3.5 text-right">
                        {{ $tab === 'clients' ? 'Spent' : 'Earned' }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @if($tab === 'freelancers')
                    @forelse($topFreelancers as $idx => $row)
                        @php $rank = $idx + 1; $u = $row->user; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-bold text-slate-700">
                                @if($rank === 1) 🥇 1
                                @elseif($rank === 2) 🥈 2
                                @elseif($rank === 3) 🥉 3
                                @else {{ $rank }}
                                @endif
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($u?->avatar_url)
                                        <img src="{{ $u->avatar_url }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center">
                                            {{ strtoupper(substr($u?->name ?? 'U', 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ $u?->name ?? 'Member' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $row->completed_count }} approved tasks</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3.5 text-right font-extrabold text-emerald-600">
                                ৳{{ number_format((float) $row->total_earned, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">No freelancer earnings ranked yet.</td></tr>
                    @endforelse
                @elseif($tab === 'clients')
                    @forelse($topClients as $idx => $u)
                        @php $rank = $idx + 1; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-bold text-slate-700">
                                @if($rank === 1) 🥇 1
                                @elseif($rank === 2) 🥈 2
                                @elseif($rank === 3) 🥉 3
                                @else {{ $rank }}
                                @endif
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($u->avatar_url)
                                        <img src="{{ $u->avatar_url }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-sky-100 text-sky-700 font-bold text-xs flex items-center justify-center">
                                            {{ strtoupper(substr($u->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div class="font-semibold text-slate-900">{{ $u->name }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-3.5 text-right font-extrabold text-blue-600">
                                ৳{{ number_format((float) $u->client_total_spent, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">No client job spending ranked yet.</td></tr>
                    @endforelse
                @else
                    @forelse($topReferrers as $idx => $row)
                        @php $rank = $idx + 1; $u = $row->beneficiary; @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-bold text-slate-700">
                                @if($rank === 1) 🥇 1
                                @elseif($rank === 2) 🥈 2
                                @elseif($rank === 3) 🥉 3
                                @else {{ $rank }}
                                @endif
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($u?->avatar_url)
                                        <img src="{{ $u->avatar_url }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-purple-100 text-purple-700 font-bold text-xs flex items-center justify-center">
                                            {{ strtoupper(substr($u?->name ?? 'U', 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ $u?->name ?? 'Member' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $row->commission_count }} referral commissions</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3.5 text-right font-extrabold text-emerald-600">
                                ৳{{ number_format((float) $row->total_earned, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-6 py-10 text-center text-slate-400">No referral earnings ranked yet.</td></tr>
                    @endforelse
                @endif
            </tbody>
        </table>
    </div>

    <p class="text-xs text-slate-400">ⓘ Rankings are updated in real-time based on lifetime approved earnings and client job spend.</p>
@endsection
