@extends('admin.layouts.app')

@section('title', "Chat with {$user->name}")
@section('header', "Live Support Chat — {$user->name}")

@section('content')
<div class="max-w-3xl space-y-4">
    <a href="{{ route('admin.livechat.index') }}" class="text-sm font-semibold text-indigo-600 hover:underline">← Back to Inbox</a>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <div class="font-bold flex items-center gap-1">
                    <span>{{ $user->name }}</span>
                    @if($user->kyc_verified)
                        @include('partials.verified-badge')
                    @endif
                </div>
                <div class="text-xs text-slate-300">{{ $user->email }} • {{ $user->phone }} • {{ $user->country }} ({{ $user->preferred_currency }})</div>
            </div>
        </div>

        <div id="adminChatScroll" class="p-5 space-y-3 max-h-[500px] overflow-y-auto bg-slate-50">
            @forelse ($messages as $m)
                @php $isAdmin = $m->sender_role === 'admin'; @endphp
                <div class="flex {{ $isAdmin ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[75%] rounded-2xl px-4 py-2.5 shadow-sm text-sm {{ $isAdmin ? 'bg-emerald-600 text-white rounded-br-none' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-none' }}">
                        @if($m->image_url)
                            <a href="{{ $m->image_url }}" target="_blank" class="block mb-2">
                                <img src="{{ $m->image_url }}" alt="Screenshot" class="max-h-56 rounded-xl object-contain bg-black/5">
                            </a>
                        @endif
                        @if($m->message)
                            <div class="whitespace-pre-line">{{ $m->message }}</div>
                        @endif
                        <div class="text-[10px] mt-1 {{ $isAdmin ? 'text-emerald-100 text-right' : 'text-slate-400' }}">
                            {{ $isAdmin ? 'Admin' : $user->name }} • {{ $m->created_at?->format('d M, h:i A') }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center text-slate-400 text-sm py-8">No messages yet.</div>
            @endforelse
        </div>

        <form method="POST" action="{{ route('admin.livechat.reply', $user) }}" enctype="multipart/form-data" class="p-4 border-t border-slate-200 bg-white space-y-2.5">
            @csrf
            <textarea name="message" rows="2" placeholder="Write your reply to {{ $user->name }}..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-500 focus:outline-none"></textarea>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <input type="file" name="image" accept="image/*" class="text-xs text-slate-600">
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">
                    Send Reply →
                </button>
            </div>
        </form>
    </div>
</div>
<script>
    const box = document.getElementById('adminChatScroll');
    if (box) box.scrollTop = box.scrollHeight;
</script>
@endsection
