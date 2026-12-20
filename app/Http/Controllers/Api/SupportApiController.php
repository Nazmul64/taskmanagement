<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportChannel;
use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupportApiController extends Controller
{
    public function channels(): JsonResponse
    {
        $channels = SupportChannel::activeCached()->map(fn (SupportChannel $c) => [
            'id' => $c->id,
            'platform' => $c->platform,
            'label' => $c->label,
            'handle_or_number' => $c->handle_or_number,
            'url' => $c->url,
        ])->values();

        return response()->json(['channels' => $channels]);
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
                'created_at' => $m->created_at?->toIso8601String(),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request): JsonResponse
    {
        $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if (! $request->filled('message') && ! $request->hasFile('image')) {
            return response()->json(['message' => 'Please enter a message or attach an image.'], 422);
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
            \App\Services\TelegramNotifier::send("💬 <b>NEW LIVE CHAT MESSAGE (APP)</b>\nFrom: <b>{$senderUser->name}</b> ({$senderUser->phone})\nMessage: {$preview}");
        })->afterResponse();

        return response()->json([
            'message' => 'Message sent to Live Support!',
            'item' => [
                'id' => $msg->id,
                'sender_role' => $msg->sender_role,
                'message' => $msg->message,
                'image_url' => $msg->image_url,
                'created_at' => $msg->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
