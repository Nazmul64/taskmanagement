<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SupportChannel;
use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerSupportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $channels = SupportChannel::activeCached();

        SupportMessage::where('user_id', $user->id)
            ->where('sender_role', 'admin')
            ->where('is_read_by_user', false)
            ->update(['is_read_by_user' => true]);

        $messages = SupportMessage::where('user_id', $user->id)
            ->orderBy('id')
            ->get();

        return view('customer.support.index', compact('user', 'channels', 'messages'));
    }

    public function messages(Request $request): JsonResponse
    {
        $user = $request->user();

        SupportMessage::where('user_id', $user->id)
            ->where('sender_role', 'admin')
            ->where('is_read_by_user', false)
            ->update(['is_read_by_user' => true]);

        $messages = SupportMessage::where('user_id', $user->id)
            ->orderBy('id')
            ->get()
            ->map(fn (SupportMessage $m) => [
                'id' => $m->id,
                'sender_role' => $m->sender_role,
                'message' => $m->message,
                'image_url' => $m->image_url,
                'created_at' => $m->created_at?->format('d M, h:i A'),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if (! $request->filled('message') && ! $request->hasFile('image')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Please enter a message or attach a screenshot.'], 422);
            }

            return back()->with('error', 'Please enter a message or attach a screenshot.');
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $dir = public_path('uploads/livechat');
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $filename = 'chat_u'.$request->user()->id.'_'.now()->format('YmdHis').'_'.Str::random(5).'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $imagePath = 'uploads/livechat/'.$filename;
        }

        $msg = SupportMessage::create([
            'user_id' => $request->user()->id,
            'sender_role' => 'user',
            'sender_id' => $request->user()->id,
            'message' => $request->input('message'),
            'image' => $imagePath,
            'is_read_by_admin' => false,
            'is_read_by_user' => true,
        ]);

        $senderUser = $request->user();
        dispatch(function () use ($senderUser, $msg) {
            $preview = $msg->message ? \Illuminate\Support\Str::limit($msg->message, 120) : 'Sent an image/screenshot';
            \App\Services\TelegramNotifier::send("💬 <b>NEW LIVE CHAT MESSAGE</b>\nFrom: <b>{$senderUser->name}</b> ({$senderUser->phone})\nMessage: {$preview}");
        })->afterResponse();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sent!',
                'item' => [
                    'id' => $msg->id,
                    'sender_role' => $msg->sender_role,
                    'message' => $msg->message,
                    'image_url' => $msg->image_url,
                    'created_at' => $msg->created_at?->format('d M, h:i A'),
                ],
            ], 201);
        }

        return back()->with('success', 'Message sent to Live Support!');
    }
}
