@extends('customer.layouts.app')

@section('title', 'Friends & Live Chat')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Friends, Requests & Live Chat</h1>
            <p class="text-xs text-slate-500 mt-0.5">Send friend requests, accept friends to start 1-on-1 live chat, or block unwanted users.</p>
        </div>
        <a href="{{ route('customer.social.feed') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50">
            ← Back to Community Feed
        </a>
    </div>

    <!-- Incoming Friend Requests -->
    @if($incoming->isNotEmpty())
        <div class="bg-white rounded-2xl border border-indigo-200 p-5 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-indigo-900">Incoming Friend Requests ({{ $incoming->count() }})</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($incoming as $req)
                    @if($req->sender)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-indigo-50/50 border border-indigo-100">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-10 rounded-full bg-indigo-600 text-white font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($req->sender->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 truncate">{{ $req->sender->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $req->created_at?->diffForHumans() }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form method="POST" action="{{ route('customer.social.friends.accept', $req) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Accept</button>
                                </form>
                                <form method="POST" action="{{ route('customer.social.friends.reject', $req) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold">Decline</button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    <!-- My Friends (Live Chat Ready) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
        <h2 class="text-sm font-bold text-slate-900">My Friends ({{ $friends->count() }})</h2>
        @if($friends->isEmpty())
            <p class="text-xs text-slate-400">You don't have any friends yet. Send a friend request below to unlock live chat!</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($friends as $friend)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 hover:border-indigo-300 transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($friend->avatar_url)
                                <img src="{{ $friend->avatar_url }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0" alt="">
                            @else
                                <div class="w-10 h-10 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($friend->name, 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-slate-900 truncate">{{ $friend->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $friend->country ?? 'Bangladesh' }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ route('customer.social.chat', $friend) }}" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                                💬 Chat
                                @if(($friend->unread_chat_count ?? 0) > 0)
                                    <span class="ml-1 px-1.5 py-0.5 rounded-full bg-rose-500 text-[10px]">{{ $friend->unread_chat_count }}</span>
                                @endif
                            </a>
                            <form method="POST" action="{{ route('customer.social.friends.unfriend', $friend) }}" onsubmit="return confirm('Unfriend {{ $friend->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold">Unfriend</button>
                            </form>
                            <form method="POST" action="{{ route('customer.social.block', $friend) }}" onsubmit="return confirm('Block {{ $friend->name }}?')">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold">Block</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Discover People -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm font-bold text-slate-900">Find & Add Friends</h2>
            <form method="GET" action="{{ route('customer.social.friends') }}" class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Search members by name..."
                       class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs focus:border-indigo-500 focus:outline-none">
                <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold">Search</button>
            </form>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($discover as $member)
                <div class="flex items-center justify-between gap-2 p-3 rounded-xl border border-slate-200">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-slate-800 text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($member->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-xs text-slate-900 truncate">{{ $member->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $member->country ?? 'Bangladesh' }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <form method="POST" action="{{ route('customer.social.friends.request', $member) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold">+ Add</button>
                        </form>
                        <form method="POST" action="{{ route('customer.social.block', $member) }}" onsubmit="return confirm('Block {{ $member->name }}?')">
                            @csrf
                            <button type="submit" class="px-2 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-semibold">Block</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 col-span-full">No members found.</p>
            @endforelse
        </div>
    </div>

    <!-- Outgoing Requests & Blocked Users -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-2.5">
            <h2 class="text-sm font-bold text-slate-900">Sent Requests ({{ $outgoing->count() }})</h2>
            @forelse($outgoing as $req)
                @if($req->receiver)
                    <div class="flex items-center justify-between text-xs p-2.5 rounded-lg bg-slate-50">
                        <span class="font-semibold text-slate-800">{{ $req->receiver->name }}</span>
                        <form method="POST" action="{{ route('customer.social.friends.reject', $req) }}">
                            @csrf
                            <button type="submit" class="text-rose-600 font-semibold hover:underline">Cancel</button>
                        </form>
                    </div>
                @endif
            @empty
                <p class="text-xs text-slate-400">No pending sent requests.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-2.5">
            <h2 class="text-sm font-bold text-slate-900">Blocked Users ({{ $blockedUsers->count() }})</h2>
            @forelse($blockedUsers as $bu)
                <div class="flex items-center justify-between text-xs p-2.5 rounded-lg bg-rose-50/50">
                    <span class="font-semibold text-slate-800">{{ $bu->name }}</span>
                    <form method="POST" action="{{ route('customer.social.unblock', $bu) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-indigo-600 font-semibold hover:underline">Unblock</button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-slate-400">You have not blocked anyone.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
