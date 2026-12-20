@extends('admin.layouts.app')

@section('title', 'Live Support Chat')
@section('header', 'Live Support Chat — Private User Conversations')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[620px]">
    <!-- LEFT: User Conversation List -->
    <div class="lg:col-span-4 border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col bg-slate-50/60">
        <div class="p-3.5 border-b border-slate-200 bg-white space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">Customers ({{ $threads->count() }})</h3>
                <span class="text-[11px] text-slate-500">Strict 1-on-1 Privacy</span>
            </div>
            <input type="text" placeholder="Search customer name or phone..." oninput="filterChatUsers(this.value)"
                   class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs focus:border-emerald-500 focus:outline-none">
        </div>

        <div class="divide-y divide-slate-200/70 overflow-y-auto max-h-[560px]">
            @forelse ($threads as $thread)
                @php
                    $u = $thread->user;
                    $isActive = $selectedUser && $selectedUser->id === $thread->user_id;
                    $lastMsg = $lastMessages[$thread->user_id] ?? null;
                @endphp
                <a href="{{ route('admin.livechat.index', ['user_id' => $thread->user_id]) }}"
                   class="chatUserRow flex items-center gap-3 px-4 py-3.5 transition {{ $isActive ? 'bg-emerald-50 border-l-4 border-emerald-600' : 'hover:bg-white' }}">
                    @if($u?->avatar_url)
                        <img src="{{ $u->avatar_url }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0">
                    @else
                        <div class="w-10 h-10 rounded-full bg-slate-900 text-white text-sm font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($u?->name ?? 'U', 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-slate-900 truncate flex items-center gap-1">
                                {{ $u?->name ?? 'User #'.$thread->user_id }}
                                @if($u?->kyc_verified)
                                    @include('partials.verified-badge')
                                @endif
                            </span>
                            @if((int) $thread->unread_count > 0 && !$isActive)
                                <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-bold shrink-0">{{ $thread->unread_count }}</span>
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-500 truncate mt-0.5">
                            @if($lastMsg)
                                {{ $lastMsg->sender_role === 'admin' ? 'You: ' : '' }}{{ $lastMsg->message ?: '📷 Sent an image' }}
                            @else
                                {{ $u?->phone ?? $u?->email }}
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <div class="p-8 text-center text-xs text-slate-400">
                    No customer support conversations yet.
                </div>
            @endforelse
        </div>
    </div>

    <!-- RIGHT: Active Private Chat Box -->
    <div class="lg:col-span-8 flex flex-col bg-white">
        @if($selectedUser)
            <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if($selectedUser->avatar_url)
                        <img src="{{ $selectedUser->avatar_url }}" class="w-9 h-9 rounded-full object-cover border border-white/30 shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($selectedUser->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="font-bold text-sm flex items-center gap-1 truncate">
                            <span>{{ $selectedUser->name }}</span>
                            @if($selectedUser->kyc_verified)
                                @include('partials.verified-badge')
                            @endif
                        </div>
                        <div class="text-[11px] text-slate-300 truncate">{{ $selectedUser->email }} • {{ $selectedUser->phone }} • {{ $selectedUser->country }} ({{ $selectedUser->preferred_currency }})</div>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-200 text-[10px] font-bold shrink-0">🔒 Private Thread #{{ $selectedUser->id }}</span>
            </div>

            <div id="adminChatScroll" class="flex-1 p-5 space-y-3 overflow-y-auto max-h-[450px] bg-slate-50">
                @forelse ($messages as $m)
                    @php $isAdmin = $m->sender_role === 'admin'; @endphp
                    <div class="flex {{ $isAdmin ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[78%] rounded-2xl px-4 py-2.5 shadow-sm text-sm {{ $isAdmin ? 'bg-emerald-600 text-white rounded-br-none' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-none' }}">
                            @if($m->image_url)
                                <a href="{{ $m->image_url }}" target="_blank" class="block mb-2">
                                    <img src="{{ $m->image_url }}" alt="Attachment" class="max-h-56 rounded-xl object-contain bg-black/5">
                                </a>
                            @endif
                            @if($m->message)
                                <div class="whitespace-pre-line">{{ $m->message }}</div>
                            @endif
                            <div class="text-[10px] mt-1 {{ $isAdmin ? 'text-emerald-100 text-right' : 'text-slate-400' }}">
                                {{ $isAdmin ? 'Admin' : $selectedUser->name }} • {{ $m->created_at?->format('d M, h:i A') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-slate-400 text-sm py-12">No messages in this conversation yet.</div>
                @endforelse
            </div>

            <form method="POST" action="{{ route('admin.livechat.reply', $selectedUser) }}" enctype="multipart/form-data" class="p-4 border-t border-slate-200 bg-white space-y-2.5">
                @csrf
                <textarea name="message" rows="2" placeholder="Write a private reply to {{ $selectedUser->name }}..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-emerald-500 focus:outline-none"></textarea>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer">
                        <span>📷 Attach Image</span>
                        <input type="file" name="image" accept="image/*" class="hidden" onchange="document.getElementById('adminChatFile').textContent = this.files[0]?.name || ''">
                    </label>
                    <span id="adminChatFile" class="text-xs text-emerald-700 truncate max-w-[200px]"></span>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">
                        Send Private Reply →
                    </button>
                </div>
            </form>
        @else
            <div class="flex-1 flex flex-col items-center justify-center p-12 text-center text-slate-400">
                <div class="text-4xl mb-2">💬</div>
                <div class="font-bold text-slate-700">Select a Customer</div>
                <div class="text-xs mt-1">Click any customer on the left panel to open their private chat box.</div>
            </div>
        @endif
    </div>
</div>

<script>
const chatBox = document.getElementById('adminChatScroll');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

function filterChatUsers(q) {
    const query = q.toLowerCase().trim();
    document.querySelectorAll('.chatUserRow').forEach(el => {
        el.style.display = el.textContent.toLowerCase().includes(query) ? '' : 'none';
    });
}
</script>
@endsection
