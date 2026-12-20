<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\SupportChannel;
use App\Models\SupportMessage;
use App\Models\User;
use App\Services\TelegramNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupportAdminController extends Controller
{
    public function index(): View
    {
        $channels = SupportChannel::orderBy('display_order')->orderBy('id')->get();
        $settings = SiteSetting::current();

        return view('admin.support.index', compact('channels', 'settings'));
    }

    public function storeChannel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'in:telegram,whatsapp,facebook,email,phone,other'],
            'label' => ['required', 'string', 'max:120'],
            'handle_or_number' => ['nullable', 'string', 'max:160'],
            'url' => ['required', 'string', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        SupportChannel::create([
            'platform' => $validated['platform'],
            'label' => $validated['label'],
            'handle_or_number' => $validated['handle_or_number'] ?? null,
            'url' => $validated['url'],
            'is_active' => true,
            'display_order' => (int) ($validated['display_order'] ?? ((int) SupportChannel::max('display_order') + 1)),
        ]);

        SupportChannel::clearCache();

        return back()->with('success', "Support channel '{$validated['label']}' added and synced to Website & App!");
    }

    public function updateChannel(Request $request, SupportChannel $channel): RedirectResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'in:telegram,whatsapp,facebook,email,phone,other'],
            'label' => ['required', 'string', 'max:120'],
            'handle_or_number' => ['nullable', 'string', 'max:160'],
            'url' => ['required', 'string', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $channel->update([
            'platform' => $validated['platform'],
            'label' => $validated['label'],
            'handle_or_number' => $validated['handle_or_number'] ?? null,
            'url' => $validated['url'],
            'display_order' => (int) ($validated['display_order'] ?? $channel->display_order),
        ]);

        SupportChannel::clearCache();

        return back()->with('success', "Support channel '{$channel->label}' updated.");
    }

    public function toggleChannel(SupportChannel $channel): RedirectResponse
    {
        $channel->update(['is_active' => ! $channel->is_active]);
        SupportChannel::clearCache();

        return back()->with('success', 'Channel visibility updated.');
    }

    public function destroyChannel(SupportChannel $channel): RedirectResponse
    {
        $channel->delete();
        SupportChannel::clearCache();

        return back()->with('success', 'Support channel deleted.');
    }

    public function updateTelegram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
        ]);

        $settings = SiteSetting::current();
        $settings->update([
            'telegram_bot_token' => trim((string) ($validated['telegram_bot_token'] ?? '')) ?: null,
            'telegram_chat_id' => trim((string) ($validated['telegram_chat_id'] ?? '')) ?: null,
            'telegram_notify_enabled' => $request->boolean('telegram_notify_enabled'),
        ]);
        SiteSetting::clearCache();

        return back()->with('success', 'Telegram Bot notification settings saved!');
    }

    public function testTelegram(): RedirectResponse
    {
        $ok = TelegramNotifier::send("✅ <b>Test Notification</b>\nTelegram Deposit & Withdrawal alerts are connected successfully!");

        return $ok
            ? back()->with('success', 'Test alert sent to your Telegram group!')
            : back()->with('error', 'Could not send Telegram alert. Check Bot Token, Group Chat ID, and ensure the bot is added to the group.');
    }

    public function liveChatIndex(Request $request): View
    {
        $threads = SupportMessage::selectRaw('user_id, MAX(id) as last_msg_id, MAX(created_at) as last_message_at, SUM(CASE WHEN sender_role = "user" AND is_read_by_admin = 0 THEN 1 ELSE 0 END) as unread_count')
            ->groupBy('user_id')
            ->orderByDesc('last_message_at')
            ->with('user:id,name,email,phone,country,currency,avatar,kyc_verified')
            ->get();

        // Include last message snippet cleanly
        $lastIds = $threads->pluck('last_msg_id')->filter()->all();
        $lastMessages = SupportMessage::whereIn('id', $lastIds)->get()->keyBy('user_id');

        $selectedUser = null;
        $messages = collect();
        $selectedUserId = $request->integer('user_id') ?: ($threads->first()?->user_id ?? null);

        if ($selectedUserId) {
            $selectedUser = User::find($selectedUserId);
            if ($selectedUser) {
                SupportMessage::where('user_id', $selectedUser->id)
                    ->where('sender_role', 'user')
                    ->where('is_read_by_admin', false)
                    ->update(['is_read_by_admin' => true]);

                // Strict single-user isolation: ONLY messages where user_id matches this user
                $messages = SupportMessage::where('user_id', $selectedUser->id)
                    ->orderBy('id')
                    ->get();
            }
        }

        return view('admin.support.livechat_index', compact('threads', 'lastMessages', 'selectedUser', 'messages'));
    }

    public function liveChatThread(User $user): RedirectResponse
    {
        return redirect()->route('admin.livechat.index', ['user_id' => $user->id]);
    }

    public function replyLiveChat(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if (! $request->filled('message') && ! $request->hasFile('image')) {
            return back()->with('error', 'Please enter a reply message or attach an image.');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $dir = public_path('uploads/livechat');
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $filename = 'chat_admin_u'.$user->id.'_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $imagePath = 'uploads/livechat/'.$filename;
        }

        $text = trim((string) $request->input('message', ''));

        SupportMessage::create([
            'user_id' => $user->id,
            'sender_role' => 'admin',
            'sender_id' => $request->user()->id,
            'message' => $text !== '' ? $text : null,
            'image' => $imagePath,
            'is_read_by_admin' => true,
            'is_read_by_user' => false,
        ]);

        // Notify ONLY this specific customer (Bell notification on Website & Flutter App)
        \App\Modules\Subscription\Models\SubscriptionNotification::create([
            'user_id' => $user->id,
            'user_subscription_id' => null,
            'type' => 'support_reply',
            'title' => 'New Reply from Live Support',
            'message' => $text !== '' ? Str::limit($text, 140) : 'Support Admin sent you an image/screenshot.',
            'is_read' => false,
        ]);

        return redirect()->route('admin.livechat.index', ['user_id' => $user->id])
            ->with('success', "Reply sent to {$user->name} (notification delivered).");
    }
}
