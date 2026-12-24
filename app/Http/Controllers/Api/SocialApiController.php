<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Friendship;
use App\Models\SocialPost;
use App\Models\SocialPostComment;
use App\Models\SocialPostLike;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SocialApiController extends Controller
{
    private function blockedUserIds(int $userId): array
    {
        $iBlocked = UserBlock::where('blocker_id', $userId)->pluck('blocked_id')->all();
        $blockedMe = UserBlock::where('blocked_id', $userId)->pluck('blocker_id')->all();

        return array_values(array_unique(array_merge($iBlocked, $blockedMe)));
    }

    private function isBlockedBetween(int $a, int $b): bool
    {
        return UserBlock::where(function ($q) use ($a, $b) {
            $q->where('blocker_id', $a)->where('blocked_id', $b);
        })->orWhere(function ($q) use ($a, $b) {
            $q->where('blocker_id', $b)->where('blocked_id', $a);
        })->exists();
    }

    private function areFriends(int $a, int $b): bool
    {
        return Friendship::where('status', 'accepted')
            ->where(function ($q) use ($a, $b) {
                $q->where(fn ($sq) => $sq->where('sender_id', $a)->where('receiver_id', $b))
                    ->orWhere(fn ($sq) => $sq->where('sender_id', $b)->where('receiver_id', $a));
            })
            ->exists();
    }

    private function formatUser(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'avatar_url' => $u->avatar_url,
            'kyc_verified' => (bool) $u->kyc_verified,
            'country' => $u->country ?? 'Bangladesh',
        ];
    }

    // ─── SOCIAL FEED (POSTS, LIKES, COMMENTS, SHARES) ──────────────────

    public function posts(Request $request): JsonResponse
    {
        $me = $request->user();
        $blockedIds = $this->blockedUserIds($me->id);
        $settings = \App\Models\SiteSetting::current();

        $posts = SocialPost::with([
            'user:id,name,avatar,kyc_verified,country',
            'sharedPost.user:id,name,avatar,kyc_verified,country',
            'comments' => fn ($q) => $q->with('user:id,name,avatar,kyc_verified')->latest()->limit(3),
        ])
            ->withCount(['likes', 'comments'])
            ->when(! empty($blockedIds), fn ($q) => $q->whereNotIn('user_id', $blockedIds))
            ->latest()
            ->limit(40)
            ->get();

        $likedPostIds = SocialPostLike::where('user_id', $me->id)
            ->whereIn('post_id', $posts->pluck('id'))
            ->pluck('post_id')
            ->all();

        $data = $posts->map(function (SocialPost $p) use ($me, $likedPostIds) {
            return [
                'id' => $p->id,
                'content' => $p->content,
                'image_url' => $p->image_url,
                'likes_count' => (int) $p->likes_count,
                'comments_count' => (int) $p->comments_count,
                'shares_count' => (int) $p->shares_count,
                'is_liked' => in_array($p->id, $likedPostIds, true),
                'is_owner' => $p->user_id === $me->id,
                'created_at' => $p->created_at?->toIso8601String(),
                'created_human' => $p->created_at?->diffForHumans(),
                'author' => $p->user ? $this->formatUser($p->user) : null,
                'shared_post' => $p->sharedPost ? [
                    'id' => $p->sharedPost->id,
                    'content' => $p->sharedPost->content,
                    'image_url' => $p->sharedPost->image_url,
                    'created_human' => $p->sharedPost->created_at?->diffForHumans(),
                    'author' => $p->sharedPost->user ? $this->formatUser($p->sharedPost->user) : null,
                ] : null,
                'recent_comments' => $p->comments->reverse()->values()->map(fn (SocialPostComment $c) => [
                    'id' => $c->id,
                    'body' => $c->body,
                    'is_owner' => $c->user_id === $me->id,
                    'created_human' => $c->created_at?->diffForHumans(),
                    'author' => $c->user ? [
                        'id' => $c->user->id,
                        'name' => $c->user->name,
                        'avatar_url' => $c->user->avatar_url,
                        'kyc_verified' => (bool) $c->user->kyc_verified,
                    ] : null,
                ]),
            ];
        });

        return response()->json([
            'social_posts_enabled' => (bool) ($settings->social_posts_enabled ?? true),
            'social_image_posts_enabled' => (bool) ($settings->social_image_posts_enabled ?? true),
            'posts' => $data,
        ]);
    }

    public function createPost(Request $request): JsonResponse
    {
        $settings = \App\Models\SiteSetting::current();
        if (! ($settings->social_posts_enabled ?? true) && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Posting is currently disabled by Admin.'], 403);
        }

        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if ($request->hasFile('image') && ! ($settings->social_image_posts_enabled ?? true) && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Image posting is currently disabled by Admin. You can still post unlimited text!'], 403);
        }

        $content = trim((string) ($validated['content'] ?? ''));
        if ($content === '' && ! $request->hasFile('image')) {
            return response()->json(['message' => 'Please write something or attach a photo.'], 422);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $relDir = 'uploads/posts/'.now()->format('Y/m');
            $dir = public_path($relDir);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'post_'.now()->format('YmdHis').'_'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $imagePath = $relDir.'/'.$filename;
        }

        $post = SocialPost::create([
            'user_id' => $request->user()->id,
            'content' => $content !== '' ? $content : null,
            'image' => $imagePath,
        ]);

        return response()->json([
            'message' => 'Post published!',
            'post' => $post->load('user:id,name,avatar,kyc_verified,country'),
        ], 201);
    }

    public function updatePost(Request $request, SocialPost $post): JsonResponse
    {
        if ($post->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'You can only edit your own posts.'], 403);
        }

        $settings = \App\Models\SiteSetting::current();
        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:5000'],
            'remove_image' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if ($request->hasFile('image') && ! ($settings->social_image_posts_enabled ?? true) && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Image posting is currently disabled by Admin.'], 403);
        }

        $imagePath = $post->image;
        if ($request->boolean('remove_image') && $imagePath) {
            if (is_file(public_path($imagePath))) {
                @unlink(public_path($imagePath));
            }
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath && is_file(public_path($imagePath))) {
                @unlink(public_path($imagePath));
            }
            $file = $request->file('image');
            $relDir = 'uploads/posts/'.now()->format('Y/m');
            $dir = public_path($relDir);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'post_'.now()->format('YmdHis').'_'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $imagePath = $relDir.'/'.$filename;
        }

        $content = trim((string) ($validated['content'] ?? ''));
        if ($content === '' && ! $imagePath && ! $post->shared_post_id) {
            return response()->json(['message' => 'Post cannot be empty.'], 422);
        }

        $post->update([
            'content' => $content !== '' ? $content : null,
            'image' => $imagePath,
        ]);

        return response()->json(['message' => 'Post updated!', 'post' => $post->fresh()]);
    }

    public function deletePost(Request $request, SocialPost $post): JsonResponse
    {
        if ($post->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($post->image && is_file(public_path($post->image))) {
            @unlink(public_path($post->image));
        }

        $post->delete();

        return response()->json(['message' => 'Post deleted.']);
    }

    public function toggleLike(Request $request, SocialPost $post): JsonResponse
    {
        $me = $request->user();
        $existing = SocialPostLike::where('post_id', $post->id)->where('user_id', $me->id)->first();
        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            SocialPostLike::create(['post_id' => $post->id, 'user_id' => $me->id]);
            $liked = true;
        }

        return response()->json([
            'is_liked' => $liked,
            'likes_count' => $post->likes()->count(),
        ]);
    }

    public function comments(Request $request, SocialPost $post): JsonResponse
    {
        $meId = $request->user()->id;
        $blockedIds = $this->blockedUserIds($meId);
        $comments = $post->comments()
            ->with('user:id,name,avatar,kyc_verified')
            ->when(! empty($blockedIds), fn ($q) => $q->whereNotIn('user_id', $blockedIds))
            ->oldest()
            ->get()
            ->map(fn (SocialPostComment $c) => [
                'id' => $c->id,
                'body' => $c->body,
                'is_owner' => $c->user_id === $meId,
                'created_human' => $c->created_at?->diffForHumans(),
                'author' => $c->user ? [
                    'id' => $c->user->id,
                    'name' => $c->user->name,
                    'avatar_url' => $c->user->avatar_url,
                    'kyc_verified' => (bool) $c->user->kyc_verified,
                ] : null,
            ]);

        return response()->json(['comments' => $comments]);
    }

    public function addComment(Request $request, SocialPost $post): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        if ($this->isBlockedBetween($request->user()->id, $post->user_id)) {
            return response()->json(['message' => 'You cannot comment on this post.'], 403);
        }

        $comment = SocialPostComment::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ])->load('user:id,name,avatar,kyc_verified');

        return response()->json([
            'message' => 'Comment added!',
            'comment' => [
                'id' => $comment->id,
                'body' => $comment->body,
                'is_owner' => true,
                'created_human' => $comment->created_at?->diffForHumans(),
                'author' => $comment->user ? [
                    'id' => $comment->user->id,
                    'name' => $comment->user->name,
                    'avatar_url' => $comment->user->avatar_url,
                    'kyc_verified' => (bool) $comment->user->kyc_verified,
                ] : null,
            ],
            'comments_count' => $post->comments()->count(),
        ], 201);
    }

    public function updateComment(Request $request, SocialPostComment $comment): JsonResponse
    {
        // Strictly only the comment author can edit their own comment
        if ($comment->user_id !== $request->user()->id) {
            return response()->json(['message' => 'You can only edit your own comment.'], 403);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $comment->update(['body' => trim($validated['body'])]);

        return response()->json([
            'message' => 'Comment updated!',
            'body' => $comment->body,
        ]);
    }

    public function deleteComment(Request $request, SocialPostComment $comment): JsonResponse
    {
        if ($comment->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'You can only delete your own comment.'], 403);
        }

        $postId = $comment->post_id;
        $comment->delete();

        return response()->json([
            'message' => 'Comment deleted.',
            'comments_count' => SocialPostComment::where('post_id', $postId)->count(),
        ]);
    }

    public function sharePost(Request $request, SocialPost $post): JsonResponse
    {
        $validated = $request->validate([
            'repost_to_feed' => ['nullable', 'boolean'],
            'caption' => ['nullable', 'string', 'max:2000'],
        ]);

        $originalId = $post->shared_post_id ?: $post->id;
        $post->increment('shares_count');

        $repost = null;
        if ($request->boolean('repost_to_feed')) {
            $repost = SocialPost::create([
                'user_id' => $request->user()->id,
                'content' => trim((string) ($validated['caption'] ?? '')) ?: null,
                'shared_post_id' => $originalId,
            ]);
        }

        return response()->json([
            'message' => $repost ? 'Shared to your Community Feed!' : 'Post link ready to share!',
            'shares_count' => (int) $post->fresh()->shares_count,
            'share_url' => url('/community#post-'.$originalId),
            'repost_id' => $repost?->id,
        ]);
    }

    public function reportPost(Request $request, SocialPost $post): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        \App\Models\SocialPostReport::create([
            'post_id' => $post->id,
            'reporter_id' => $request->user()->id,
            'reason' => trim($validated['reason']),
            'details' => trim((string) ($validated['details'] ?? '')) ?: null,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Post reported to our moderation team. Thank you for keeping the community safe.'], 201);
    }

    // ─── FRIENDS, REQUESTS & BLOCKING ──────────────────────────────────

    public function friendsOverview(Request $request): JsonResponse
    {
        $me = $request->user();
        $search = trim((string) $request->query('q', ''));
        $iBlockedIds = UserBlock::where('blocker_id', $me->id)->pluck('blocked_id')->all();
        $blockedMeIds = UserBlock::where('blocked_id', $me->id)->pluck('blocker_id')->all();
        $allBlockedIds = array_values(array_unique(array_merge($iBlockedIds, $blockedMeIds)));

        $accepted = Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->where('sender_id', $me->id)->orWhere('receiver_id', $me->id))
            ->with(['sender:id,name,avatar,kyc_verified,country', 'receiver:id,name,avatar,kyc_verified,country'])
            ->latest('accepted_at')
            ->get();

        $friendIds = [];
        $friends = [];
        foreach ($accepted as $f) {
            $other = $f->sender_id === $me->id ? $f->receiver : $f->sender;
            if (! $other || in_array($other->id, $allBlockedIds, true)) {
                continue;
            }
            $friendIds[] = $other->id;
            $unread = UserChatMessage::where('sender_id', $other->id)
                ->where('receiver_id', $me->id)
                ->where('is_read', false)
                ->count();
            $lastMsg = UserChatMessage::where(function ($q) use ($me, $other) {
                $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $other->id))
                    ->orWhere(fn ($sq) => $sq->where('sender_id', $other->id)->where('receiver_id', $me->id));
            })->latest()->first();

            $friends[] = array_merge($this->formatUser($other), [
                'friendship_id' => $f->id,
                'unread_count' => $unread,
                'last_message' => $lastMsg?->message ?: ($lastMsg?->image ? '📷 Photo' : null),
                'last_message_human' => $lastMsg?->created_at?->diffForHumans(),
            ]);
        }

        $incoming = Friendship::where('receiver_id', $me->id)
            ->where('status', 'pending')
            ->when(! empty($allBlockedIds), fn ($q) => $q->whereNotIn('sender_id', $allBlockedIds))
            ->with('sender:id,name,avatar,kyc_verified,country')
            ->latest()
            ->get()
            ->map(fn (Friendship $f) => [
                'friendship_id' => $f->id,
                'created_human' => $f->created_at?->diffForHumans(),
                'user' => $f->sender ? $this->formatUser($f->sender) : null,
            ]);

        $outgoing = Friendship::where('sender_id', $me->id)
            ->where('status', 'pending')
            ->when(! empty($allBlockedIds), fn ($q) => $q->whereNotIn('receiver_id', $allBlockedIds))
            ->with('receiver:id,name,avatar,kyc_verified,country')
            ->latest()
            ->get()
            ->map(fn (Friendship $f) => [
                'friendship_id' => $f->id,
                'created_human' => $f->created_at?->diffForHumans(),
                'user' => $f->receiver ? $this->formatUser($f->receiver) : null,
            ]);

        $pendingOtherIds = array_merge(
            Friendship::where('sender_id', $me->id)->where('status', 'pending')->pluck('receiver_id')->all(),
            Friendship::where('receiver_id', $me->id)->where('status', 'pending')->pluck('sender_id')->all(),
        );

        $excludeDiscover = array_values(array_unique(array_merge([$me->id], $friendIds, $pendingOtherIds, $allBlockedIds)));

        $discover = User::where('is_active', true)
            ->whereNotIn('id', $excludeDiscover)
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('referral_code', 'like', "%{$search}%")))
            ->latest()
            ->limit(25)
            ->get(['id', 'name', 'avatar', 'kyc_verified', 'country'])
            ->map(fn (User $u) => $this->formatUser($u));

        $blockedUsers = User::whereIn('id', $iBlockedIds)
            ->get(['id', 'name', 'avatar', 'kyc_verified', 'country'])
            ->map(fn (User $u) => $this->formatUser($u));

        return response()->json([
            'friends' => $friends,
            'incoming_requests' => $incoming,
            'outgoing_requests' => $outgoing,
            'discover_users' => $discover,
            'blocked_users' => $blockedUsers,
        ]);
    }

    public function sendFriendRequest(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        if ($user->id === $me->id) {
            return response()->json(['message' => 'You cannot add yourself as a friend.'], 422);
        }
        if ($this->isBlockedBetween($me->id, $user->id)) {
            return response()->json(['message' => 'Cannot send friend request to this user.'], 403);
        }

        $existing = Friendship::where(function ($q) use ($me, $user) {
            $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
                ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id));
        })->first();

        if ($existing) {
            if ($existing->status === 'accepted') {
                return response()->json(['message' => 'You are already friends.'], 422);
            }
            if ($existing->status === 'pending') {
                if ($existing->receiver_id === $me->id) {
                    $existing->update(['status' => 'accepted', 'accepted_at' => now()]);

                    return response()->json(['message' => "You and {$user->name} are now friends!"]);
                }

                return response()->json(['message' => 'Friend request already sent.'], 422);
            }
            $existing->update(['sender_id' => $me->id, 'receiver_id' => $user->id, 'status' => 'pending', 'accepted_at' => null]);

            return response()->json(['message' => "Friend request sent to {$user->name}!"]);
        }

        Friendship::create([
            'sender_id' => $me->id,
            'receiver_id' => $user->id,
            'status' => 'pending',
        ]);

        return response()->json(['message' => "Friend request sent to {$user->name}!"], 201);
    }

    public function acceptFriendRequest(Request $request, Friendship $friendship): JsonResponse
    {
        $me = $request->user();
        if ($friendship->receiver_id !== $me->id || $friendship->status !== 'pending') {
            return response()->json(['message' => 'Invalid friend request.'], 403);
        }

        $friendship->update(['status' => 'accepted', 'accepted_at' => now()]);

        return response()->json(['message' => 'Friend request accepted! You can now chat live.']);
    }

    public function rejectFriendRequest(Request $request, Friendship $friendship): JsonResponse
    {
        $me = $request->user();
        if ($friendship->receiver_id !== $me->id && $friendship->sender_id !== $me->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $friendship->delete();

        return response()->json(['message' => 'Friend request removed.']);
    }

    public function unfriend(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        Friendship::where(function ($q) use ($me, $user) {
            $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
                ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id));
        })->delete();

        return response()->json(['message' => "Removed {$user->name} from your friends."]);
    }

    public function blockUser(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        if ($user->id === $me->id) {
            return response()->json(['message' => 'You cannot block yourself.'], 422);
        }

        UserBlock::firstOrCreate([
            'blocker_id' => $me->id,
            'blocked_id' => $user->id,
        ]);

        // Also remove any friendship between them
        Friendship::where(function ($q) use ($me, $user) {
            $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
                ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id));
        })->delete();

        return response()->json(['message' => "{$user->name} has been blocked."]);
    }

    public function unblockUser(Request $request, User $user): JsonResponse
    {
        UserBlock::where('blocker_id', $request->user()->id)
            ->where('blocked_id', $user->id)
            ->delete();

        return response()->json(['message' => "{$user->name} has been unblocked."]);
    }

    // ─── USER-TO-USER LIVE CHAT ────────────────────────────────────────

    public function chatMessages(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        if ($this->isBlockedBetween($me->id, $user->id)) {
            return response()->json(['message' => 'Chat is unavailable because one of you has blocked the other.'], 403);
        }
        if (! $this->areFriends($me->id, $user->id)) {
            return response()->json(['message' => 'You must be friends to chat with this user.'], 403);
        }

        UserChatMessage::where('sender_id', $user->id)
            ->where('receiver_id', $me->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = UserChatMessage::where(function ($q) use ($me, $user) {
            $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
                ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id));
        })
            ->orderBy('id')
            ->limit(150)
            ->get()
            ->map(fn (UserChatMessage $m) => [
                'id' => $m->id,
                'is_mine' => $m->sender_id === $me->id,
                'message' => $m->message,
                'image_url' => $m->image_url,
                'created_at' => $m->created_at?->toIso8601String(),
                'created_human' => $m->created_at?->format('h:i A'),
            ]);

        return response()->json([
            'friend' => $this->formatUser($user),
            'messages' => $messages,
        ]);
    }

    public function sendChatMessage(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        if ($this->isBlockedBetween($me->id, $user->id)) {
            return response()->json(['message' => 'Chat is unavailable because one of you has blocked the other.'], 403);
        }
        if (! $this->areFriends($me->id, $user->id)) {
            return response()->json(['message' => 'Accept friend request first to chat live.'], 403);
        }

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $text = trim((string) ($validated['message'] ?? ''));
        if ($text === '' && ! $request->hasFile('image')) {
            return response()->json(['message' => 'Please enter a message or attach an image.'], 422);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $relDir = 'uploads/social_chat/'.now()->format('Y/m');
            $dir = public_path($relDir);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = 'uchat_'.now()->format('YmdHis').'_'.Str::random(8).'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $filename);
            $imagePath = $relDir.'/'.$filename;
        }

        $msg = UserChatMessage::create([
            'sender_id' => $me->id,
            'receiver_id' => $user->id,
            'message' => $text !== '' ? $text : null,
            'image' => $imagePath,
            'is_read' => false,
        ]);

        return response()->json([
            'message' => 'Sent!',
            'data' => [
                'id' => $msg->id,
                'is_mine' => true,
                'message' => $msg->message,
                'image_url' => $msg->image_url,
                'created_at' => $msg->created_at?->toIso8601String(),
                'created_human' => $msg->created_at?->format('h:i A'),
            ],
        ], 201);
    }
}
