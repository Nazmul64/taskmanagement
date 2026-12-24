@extends('customer.layouts.app')

@section('title', 'Chat with '.$user->name)

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden flex flex-col" style="height: 75vh;">
    <!-- Header -->
    <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('customer.social.friends') }}" class="text-slate-300 hover:text-white text-sm font-bold">←</a>
            <div class="w-9 h-9 rounded-full bg-emerald-500 text-white font-bold flex items-center justify-center shrink-0">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <div class="font-bold text-sm truncate">{{ $user->name }}</div>
                <div class="text-[11px] text-emerald-300">Live Chat • Friends</div>
            </div>
        </div>
        <form method="POST" action="{{ route('customer.social.block', $user) }}" onsubmit="return confirm('Block {{ $user->name }}?')">
            @csrf
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600/90 hover:bg-rose-600 text-white text-xs font-semibold">Block User</button>
        </form>
    </div>

    <!-- Messages -->
    <div id="chatMessagesBox" class="flex-1 overflow-y-auto p-4 space-y-2.5 bg-slate-50">
        @foreach($messages as $m)
            @php $mine = $m->sender_id === auth()->id(); @endphp
            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[78%] rounded-2xl px-3.5 py-2 text-sm {{ $mine ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-800' }}">
                    @if($m->image_url)
                        <a href="{{ $m->image_url }}" target="_blank">
                            <img src="{{ $m->image_url }}" class="rounded-lg max-h-56 mb-1.5 object-contain" alt="">
                        </a>
                    @endif
                    @if($m->message)
                        <div class="whitespace-pre-wrap">{{ $m->message }}</div>
                    @endif
                    <div class="text-[10px] mt-1 {{ $mine ? 'text-indigo-200' : 'text-slate-400' }} text-right">{{ $m->created_at?->format('h:i A') }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Composer -->
    <form method="POST" action="{{ route('customer.social.chat.send', $user) }}" enctype="multipart/form-data"
          class="p-3 border-t border-slate-200 bg-white flex items-center gap-2">
        @csrf
        <label class="px-2.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer shrink-0" title="Attach Image">
            📷
            <input type="file" name="image" accept="image/*" class="hidden">
        </label>
        <input type="text" name="message" placeholder="Type a message..." autocomplete="off"
               class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none">
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shrink-0">
            Send
        </button>
    </form>
</div>

<script>
const box = document.getElementById('chatMessagesBox');
if (box) box.scrollTop = box.scrollHeight;

setInterval(async () => {
    try {
        const res = await fetch('{{ route('customer.social.chat.poll', $user) }}');
        if (!res.ok) return;
        const data = await res.json();
        if (!data.messages) return;
        const atBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 60;
        box.innerHTML = data.messages.map(m => `
            <div class="flex ${m.is_mine ? 'justify-end' : 'justify-start'}">
                <div class="max-w-[78%] rounded-2xl px-3.5 py-2 text-sm ${m.is_mine ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-800'}">
                    ${m.image_url ? `<a href="${m.image_url}" target="_blank"><img src="${m.image_url}" class="rounded-lg max-h-56 mb-1.5 object-contain"></a>` : ''}
                    ${m.message ? `<div class="whitespace-pre-wrap">${m.message.replace(/</g, '&lt;')}</div>` : ''}
                    <div class="text-[10px] mt-1 ${m.is_mine ? 'text-indigo-200' : 'text-slate-400'} text-right">${m.time || ''}</div>
                </div>
            </div>
        `).join('');
        if (atBottom) box.scrollTop = box.scrollHeight;
    } catch (e) {}
}, 4000);
</script>
@endsection
