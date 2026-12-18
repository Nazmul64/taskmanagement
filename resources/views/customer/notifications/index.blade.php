@extends('customer.layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Notifications</h1>
            <p class="text-sm text-slate-500 mt-0.5">Updates on your subscriptions, task approvals, and wallet credits.</p>
        </div>
        @if($notifications->where('is_read', false)->isNotEmpty())
            <form method="POST" action="{{ route('customer.notifications.read_all') }}">
                @csrf
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
                    Mark All as Read
                </button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if($notifications->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">You have no notifications yet.</div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($notifications as $notif)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 {{ $notif->is_read ? '' : 'bg-indigo-50/40' }}">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                @if(!$notif->is_read)
                                    <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                @endif
                                <h3 class="font-bold text-sm text-slate-900">{{ $notif->title }}</h3>
                            </div>
                            <p class="text-sm text-slate-600">{{ $notif->message }}</p>
                            <div class="text-xs text-slate-400">{{ $notif->created_at?->format('d M Y, h:i A') }} ({{ $notif->created_at?->diffForHumans() }})</div>
                        </div>

                        @if(!$notif->is_read)
                            <form method="POST" action="{{ route('customer.notifications.read', $notif) }}" class="shrink-0">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-indigo-600 hover:bg-indigo-50">
                                    Mark Read
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
