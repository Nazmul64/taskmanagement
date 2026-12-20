@extends('admin.layouts.app')

@section('title', 'Customer Support & Telegram Bot')
@section('header', 'Support Channels (Telegram / WhatsApp) & Instant Alerts')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Support Channel -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div>
            <h3 class="font-bold text-slate-900">Add Telegram / WhatsApp / Support Link</h3>
            <p class="text-xs text-slate-500 mt-0.5">Add unlimited Telegram groups, WhatsApp numbers, Facebook pages, etc. Shown automatically on Website & Flutter App Support pages.</p>
        </div>

        <form method="POST" action="{{ route('admin.support.channels.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Platform *</label>
                    <select name="platform" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="telegram">Telegram Group / Channel</option>
                        <option value="whatsapp">WhatsApp Number / Group</option>
                        <option value="facebook">Facebook Page / Group</option>
                        <option value="email">Email Support</option>
                        <option value="phone">Phone Call</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Display Label *</label>
                    <input type="text" name="label" required placeholder="e.g. Official Telegram Group" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Handle / Number (Optional)</label>
                    <input type="text" name="handle_or_number" placeholder="e.g. @nexplayuk or +88017..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Order</label>
                    <input type="number" name="display_order" value="0" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Direct Link / URL *</label>
                <input type="text" name="url" required placeholder="https://t.me/... or https://wa.me/88017..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm">
                + Add Support Account
            </button>
        </form>
    </div>

    <!-- Telegram Bot Deposit/Withdraw Alerts -->
    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div>
            <h3 class="font-bold text-slate-900">Telegram Instant Deposit & Withdrawal Alerts</h3>
            <p class="text-xs text-slate-500 mt-0.5">Whenever any customer submits a Deposit or Withdrawal, an instant alert is sent to your Telegram group (runs asynchronously so website loading stays fast).</p>
        </div>

        <form method="POST" action="{{ route('admin.support.telegram.update') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Telegram Bot Token (from @BotFather)</label>
                <input type="text" name="telegram_bot_token" value="{{ old('telegram_bot_token', $settings->telegram_bot_token) }}" placeholder="123456789:AAH..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Telegram Group / Channel Chat ID</label>
                <input type="text" name="telegram_chat_id" value="{{ old('telegram_chat_id', $settings->telegram_chat_id) }}" placeholder="-1001234567890" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
            </div>
            <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 pt-1">
                <input type="checkbox" name="telegram_notify_enabled" value="1" @checked($settings->telegram_notify_enabled) class="rounded border-slate-300">
                Enable Instant Telegram Alerts for Deposits & Withdrawals
            </label>
            <div class="flex flex-wrap gap-2 pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold">
                    Save Bot Settings
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.support.telegram.test') }}" class="pt-1 border-t border-slate-100">
            @csrf
            <button type="submit" class="text-xs font-bold text-sky-700 hover:underline">
                ↗ Send Test Notification to Telegram Group
            </button>
        </form>
    </div>
</div>

<!-- Channels List -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-bold text-slate-900">Active Support Channels ({{ $channels->count() }})</h3>
        <a href="{{ route('admin.livechat.index') }}" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700">Open Live Chat Inbox →</a>
    </div>
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">Platform</th>
                <th class="px-4 py-3">Label & Handle / Link</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Edit / Delete</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($channels as $ch)
                <tr>
                    <td class="px-4 py-3 capitalize font-semibold text-slate-800">{{ $ch->platform }}</td>
                    <td class="px-4 py-3">
                        <div class="font-bold text-slate-900">{{ $ch->label }}</div>
                        @if($ch->handle_or_number)
                            <div class="text-xs text-slate-600 font-mono">{{ $ch->handle_or_number }}</div>
                        @endif
                        <a href="{{ $ch->url }}" target="_blank" class="text-xs text-sky-600 hover:underline break-all">{{ $ch->url }}</a>
                        <details class="mt-2">
                            <summary class="text-xs font-semibold text-indigo-600 cursor-pointer hover:underline">Edit</summary>
                            <form method="POST" action="{{ route('admin.support.channels.update', $ch) }}" class="mt-2 p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-2 max-w-lg">
                                @csrf @method('PUT')
                                <div class="grid grid-cols-2 gap-2">
                                    <select name="platform" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                        @foreach(['telegram','whatsapp','facebook','email','phone','other'] as $p)
                                            <option value="{{ $p }}" @selected($ch->platform === $p)>{{ ucfirst($p) }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="label" value="{{ $ch->label }}" required class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" name="handle_or_number" value="{{ $ch->handle_or_number }}" placeholder="Handle / Number" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                    <input type="number" name="display_order" value="{{ $ch->display_order }}" class="rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                </div>
                                <input type="text" name="url" value="{{ $ch->url }}" required class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                <button type="submit" class="px-3 py-1 rounded bg-emerald-600 text-white text-xs font-bold">Save</button>
                            </form>
                        </details>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $ch->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $ch->is_active ? 'Active' : 'Hidden' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right space-x-2 text-xs whitespace-nowrap">
                        <form method="POST" action="{{ route('admin.support.channels.toggle', $ch) }}" class="inline">
                            @csrf
                            <button class="text-amber-600 font-semibold hover:underline">{{ $ch->is_active ? 'Hide' : 'Show' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.support.channels.destroy', $ch) }}" class="inline" onsubmit="return confirm('Delete this support channel?')">
                            @csrf @method('DELETE')
                            <button class="text-rose-600 font-semibold hover:underline">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">No support channels added yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
