@extends('customer.layouts.app')

@section('title', 'Customer Support & Live Chat')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Customer Support & Live Chat</h1>
            <p class="text-sm text-slate-500 mt-0.5">Join our official Telegram / WhatsApp groups or chat live with Admin and share screenshots.</p>
        </div>

        <!-- Admin-Configured Telegram / WhatsApp Support Channels -->
        @if($channels->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($channels as $ch)
                    @php
                        $bg = match($ch->platform) {
                            'telegram' => 'bg-sky-50 border-sky-200 hover:border-sky-400 text-sky-900',
                            'whatsapp' => 'bg-emerald-50 border-emerald-200 hover:border-emerald-400 text-emerald-900',
                            'facebook' => 'bg-blue-50 border-blue-200 hover:border-blue-400 text-blue-900',
                            default => 'bg-white border-slate-200 hover:border-slate-400 text-slate-900',
                        };
                        $icon = match($ch->platform) {
                            'telegram' => '✈️',
                            'whatsapp' => '💬',
                            'facebook' => '📘',
                            'email' => '✉️',
                            'phone' => '📞',
                            default => '🔗',
                        };
                    @endphp
                    <a href="{{ $ch->url }}" target="_blank" rel="noopener"
                       class="rounded-2xl border p-4 flex items-center gap-3.5 shadow-sm transition {{ $bg }}">
                        <div class="w-11 h-11 rounded-xl bg-white shadow-sm flex items-center justify-center text-xl shrink-0">{{ $icon }}</div>
                        <div class="min-w-0">
                            <div class="font-bold text-sm truncate">{{ $ch->label }}</div>
                            <div class="text-xs opacity-75 truncate">{{ $ch->handle_or_number ?: ucfirst($ch->platform) }} • Join ↗</div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        <!-- Live Support Chat Box (Text + Image Sharing saved in public/uploads/livechat/) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <div class="font-bold text-sm flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                        <span>Live Support Chat (Admin Direct)</span>
                    </div>
                    <div class="text-[11px] text-slate-300 mt-0.5">Send messages & screenshots directly to Admin — replies appear automatically.</div>
                </div>
                <button type="button" onclick="refreshChat()" class="px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold">↻ Refresh</button>
            </div>

            <div id="chatMessagesBox" class="p-5 space-y-3 min-h-[300px] max-h-[460px] overflow-y-auto bg-slate-50">
                @forelse ($messages as $m)
                    @php $isUser = $m->sender_role === 'user'; @endphp
                    <div class="flex {{ $isUser ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[78%] rounded-2xl px-4 py-2.5 shadow-sm text-sm {{ $isUser ? 'bg-emerald-600 text-white rounded-br-none' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-none' }}">
                            @if($m->image_url)
                                <a href="{{ $m->image_url }}" target="_blank" class="block mb-2">
                                    <img src="{{ $m->image_url }}" alt="Attachment" class="max-h-56 rounded-xl object-contain">
                                </a>
                            @endif
                            @if($m->message)
                                <div class="whitespace-pre-line">{{ $m->message }}</div>
                            @endif
                            <div class="text-[10px] mt-1 {{ $isUser ? 'text-emerald-100 text-right' : 'text-slate-400' }}">
                                {{ $isUser ? 'You' : 'Support Admin' }} • {{ $m->created_at?->format('d M, h:i A') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div id="emptyChatHint" class="text-center text-slate-400 text-sm py-12">
                        No messages yet. Say hello or attach a screenshot to start chatting with Support!
                    </div>
                @endforelse
            </div>

            <form method="POST" action="{{ route('customer.support.send') }}" enctype="multipart/form-data" class="p-4 border-t border-slate-200 bg-white space-y-3">
                @csrf
                <textarea name="message" rows="2" placeholder="Write your message here..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none"></textarea>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer transition">
                        <span>📷 Attach Screenshot / Image</span>
                        <input type="file" name="image" accept="image/*" class="hidden" onchange="document.getElementById('chatFileName').textContent = this.files[0]?.name || ''">
                    </label>
                    <span id="chatFileName" class="text-xs text-emerald-700 font-medium truncate max-w-[180px]"></span>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-sm font-bold shadow-sm transition">
                        Send Message →
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const chatBox = document.getElementById('chatMessagesBox');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

async function refreshChat() {
    try {
        const res = await fetch(@json(route('customer.support.messages')), { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        const items = data.messages || [];
        if (!items.length) return;
        chatBox.innerHTML = items.map(m => {
            const isUser = m.sender_role === 'user';
            const img = m.image_url ? `<a href="${m.image_url}" target="_blank" class="block mb-2"><img src="${m.image_url}" class="max-h-56 rounded-xl object-contain"></a>` : '';
            const txt = m.message ? `<div class="whitespace-pre-line">${escapeHtml(m.message)}</div>` : '';
            return `<div class="flex ${isUser ? 'justify-end' : 'justify-start'}">
                <div class="max-w-[78%] rounded-2xl px-4 py-2.5 shadow-sm text-sm ${isUser ? 'bg-emerald-600 text-white rounded-br-none' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-none'}">
                    ${img}${txt}
                    <div class="text-[10px] mt-1 ${isUser ? 'text-emerald-100 text-right' : 'text-slate-400'}">${isUser ? 'You' : 'Support Admin'} • ${m.created_at || ''}</div>
                </div>
            </div>`;
        }).join('');
        chatBox.scrollTop = chatBox.scrollHeight;
    } catch (_) {}
}

setInterval(refreshChat, 8000);
</script>
@endpush
