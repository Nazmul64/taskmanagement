<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Friendship;
use App\Models\SocialPost;
use App\Models\SocialPostComment;
use App\Models\SocialPostLike;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerSocialController extends Controller
{
    private function blockedUserIds(int $userId): array
    {
        return array_values(array_unique(array_merge(
            UserBlock::where('blocker_id', $userId)->pluck('blocked_id')->all(),
            UserBlock::where('blocked_id', $userId)->pluck('blocker_id')->all(),
        )));
    }

    private function isBlockedBetween(int $a, int $b): bool
    {
        return UserBlock::where(fn ($q) => $q->where('blocker_id', $a)->where('blocked_id', $b))
            ->orWhere(fn ($q) => $q->where('blocker_id', $b)->where('blocked_id', $a))
            ->exists();
    }

    private function areFriends(int $a, int $b): bool
    {
        return Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->where(fn ($sq) => $sq->where('sender_id', $a)->where('receiver_id', $b))
                ->orWhere(fn ($sq) => $sq->where('sender_id', $b)->where('receiver_id', $a)))
            ->exists();
    }

    public function feed(Request $request): View
    {
        $me = $request->user();
        $blockedIds = $this->blockedUserIds($me->id);
        $settings = \App\Models\SiteSetting::current();

        $posts = SocialPost::with([
            'user:id,name,avatar,kyc_verified,country',
            'sharedPost.user:id,name,avatar,kyc_verified,country',
            'comments' => fn ($q) => $q->with('user:id,name,avatar,kyc_verified')->latest()->limit(5),
        ])
            ->withCount(['likes', 'comments'])
            ->when(! empty($blockedIds), fn ($q) => $q->whereNotIn('user_id', $blockedIds))
            ->latest()
            ->paginate(20);

        $likedPostIds = SocialPostLike::where('user_id', $me->id)
            ->whereIn('post_id', $posts->pluck('id'))
            ->pluck('post_id')
            ->all();

        $incomingCount = Friendship::where('receiver_id', $me->id)->where('status', 'pending')->count();
        $unreadChatCount = UserChatMessage::where('receiver_id', $me->id)->where('is_read', false)->count();
        $socialPostsEnabled = (bool) ($settings->social_posts_enabled ?? true);
        $socialImagePostsEnabled = (bool) ($settings->social_image_posts_enabled ?? true);

        return view('customer.social.feed', compact('posts', 'likedPostIds', 'incomingCount', 'unreadChatCount', 'socialPostsEnabled', 'socialImagePostsEnabled'));
    }

    public function createPost(Request $request): RedirectResponse
    {
        $settings = \App\Models\SiteSetting::current();
        if (! ($settings->social_posts_enabled ?? true) && ! $request->user()->isAdmin()) {
            return back()->with('error', 'Posting is currently disabled by Admin.');
        }

        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        if ($request->hasFile('image') && ! ($settings->social_image_posts_enabled ?? true) && ! $request->user()->isAdmin()) {
            return back()->with('error', 'Image posting is currently disabled by Admin. You can post unlimited text!');
        }

        $content = trim((string) ($validated['content'] ?? ''));
        if ($content === '' && ! $request->hasFile('image')) {
            return back()->with('error', 'Please write something or attach a photo.');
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

        SocialPost::create([
            'user_id' => $request->user()->id,
            'content' => $content !== '' ? $content : null,
            'image' => $imagePath,
        ]);

        return back()->with('success', 'Post published to Community Feed!');
    }

    public function updatePost(Request $request, SocialPost $post): RedirectResponse
    {
        if ($post->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:5000'],
            'remove_image' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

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

        $post->update([
            'content' => trim((string) ($validated['content'] ?? '')) ?: null,
            'image' => $imagePath,
        ]);

        return back()->with('success', 'Post updated!');
    }

    public function deletePost(Request $request, SocialPost $post): RedirectResponse
    {
        if ($post->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }
        if ($post->image && is_file(public_path($post->image))) {
            @unlink(public_path($post->image));
        }
        $post->delete();

        return back()->with('success', 'Post deleted.');
    }

    public function toggleLike(Request $request, SocialPost $post): RedirectResponse
    {
        $existing = SocialPostLike::where('post_id', $post->id)->where('user_id', $request->user()->id)->first();
        if ($existing) {
            $existing->delete();
        } else {
            SocialPostLike::create(['post_id' => $post->id, 'user_id' => $request->user()->id]);
        }

        return back();
    }

    public function addComment(Request $request, SocialPost $post): RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        if ($this->isBlockedBetween($request->user()->id, $post->user_id)) {
            return back()->with('error', 'You cannot comment on this post.');
        }
        SocialPostComment::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        return back()->with('success', 'Comment posted.');
    }

    public function updateComment(Request $request, SocialPostComment $comment): RedirectResponse
    {
        if ($comment->user_id !== $request->user()->id) {
            abort(403, 'You can only edit your own comment.');
        }
        $validated = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $comment->update(['body' => trim($validated['body'])]);

        return back()->with('success', 'Comment updated!');
    }

    public function deleteComment(Request $request, SocialPostComment $comment): RedirectResponse
    {
        if ($comment->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }
        $comment->delete();

        return back()->with('success', 'Comment deleted.');
    }

    public function sharePost(Request $request, SocialPost $post): RedirectResponse
    {
        $originalId = $post->shared_post_id ?: $post->id;
        $post->increment('shares_count');

        if ($request->boolean('repost_to_feed')) {
            SocialPost::create([
                'user_id' => $request->user()->id,
                'content' => trim((string) $request->input('caption', '')) ?: null,
                'shared_post_id' => $originalId,
            ]);

            return back()->with('success', 'Shared to your Community Feed!');
        }

        return back()->with('success', 'Post shared!');
    }

    public function reportPost(Request $request, SocialPost $post): RedirectResponse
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

        return back()->with('success', 'Post reported to Admin moderation. Thank you!');
    }

    public function friends(Request $request): View
    {
        $me = $request->user();
        $search = trim((string) $request->query('q', ''));
        $iBlockedIds = UserBlock::where('blocker_id', $me->id)->pluck('blocked_id')->all();
        $blockedMeIds = UserBlock::where('blocked_id', $me->id)->pluck('blocker_id')->all();
        $allBlockedIds = array_values(array_unique(array_merge($iBlockedIds, $blockedMeIds)));

        $accepted = Friendship::where('status', 'accepted')
            ->where(fn ($q) => $q->where('sender_id', $me->id)->orWhere('receiver_id', $me->id))
            ->with(['sender', 'receiver'])
            ->latest('accepted_at')
            ->get();

        $friendIds = [];
        $friends = collect();
        foreach ($accepted as $f) {
            $other = $f->sender_id === $me->id ? $f->receiver : $f->sender;
            if (! $other || in_array($other->id, $allBlockedIds, true)) {
                continue;
            }
            $friendIds[] = $other->id;
            $other->unread_chat_count = UserChatMessage::where('sender_id', $other->id)
                ->where('receiver_id', $me->id)
                ->where('is_read', false)
                ->count();
            $friends->push($other);
        }

        $incoming = Friendship::where('receiver_id', $me->id)
            ->where('status', 'pending')
            ->when(! empty($allBlockedIds), fn ($q) => $q->whereNotIn('sender_id', $allBlockedIds))
            ->with('sender')
            ->latest()
            ->get();

        $outgoing = Friendship::where('sender_id', $me->id)
            ->where('status', 'pending')
            ->when(! empty($allBlockedIds), fn ($q) => $q->whereNotIn('receiver_id', $allBlockedIds))
            ->with('receiver')
            ->latest()
            ->get();

        $pendingIds = array_merge(
            $incoming->pluck('sender_id')->all(),
            $outgoing->pluck('receiver_id')->all(),
        );
        $exclude = array_values(array_unique(array_merge([$me->id], $friendIds, $pendingIds, $allBlockedIds)));

        $discover = User::where('is_active', true)
            ->whereNotIn('id', $exclude)
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->limit(24)
            ->get();

        $blockedUsers = User::whereIn('id', $iBlockedIds)->get();

        return view('customer.social.friends', compact('friends', 'incoming', 'outgoing', 'discover', 'blockedUsers', 'search'));
    }

    public function sendFriendRequest(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        if ($user->id === $me->id || $this->isBlockedBetween($me->id, $user->id)) {
            return back()->with('error', 'Cannot send friend request to this user.');
        }

        $existing = Friendship::where(fn ($q) => $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
            ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id)))->first();

        if (! $existing) {
            Friendship::create(['sender_id' => $me->id, 'receiver_id' => $user->id, 'status' => 'pending']);
        } elseif ($existing->status === 'pending' && $existing->receiver_id === $me->id) {
            $existing->update(['status' => 'accepted', 'accepted_at' => now()]);

            return back()->with('success', "You and {$user->name} are now friends!");
        }

        return back()->with('success', "Friend request sent to {$user->name}!");
    }

    public function acceptFriendRequest(Request $request, Friendship $friendship): RedirectResponse
    {
        if ($friendship->receiver_id !== $request->user()->id) {
            abort(403);
        }
        $friendship->update(['status' => 'accepted', 'accepted_at' => now()]);

        return back()->with('success', 'Friend request accepted! You can now live chat.');
    }

    public function rejectFriendRequest(Request $request, Friendship $friendship): RedirectResponse
    {
        if ($friendship->receiver_id !== $request->user()->id && $friendship->sender_id !== $request->user()->id) {
            abort(403);
        }
        $friendship->delete();

        return back()->with('success', 'Friend request removed.');
    }

    public function unfriend(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        Friendship::where(fn ($q) => $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
            ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id)))->delete();

        return back()->with('success', "Removed {$user->name} from friends.");
    }

    public function blockUser(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        if ($user->id === $me->id) {
            return back()->with('error', 'Cannot block yourself.');
        }
        UserBlock::firstOrCreate(['blocker_id' => $me->id, 'blocked_id' => $user->id]);
        Friendship::where(fn ($q) => $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
            ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id)))->delete();

        return redirect()->route('customer.social.friends')->with('success', "{$user->name} has been blocked.");
    }

    public function unblockUser(Request $request, User $user): RedirectResponse
    {
        UserBlock::where('blocker_id', $request->user()->id)->where('blocked_id', $user->id)->delete();

        return back()->with('success', "{$user->name} has been unblocked.");
    }

    public function chat(Request $request, User $user): View|RedirectResponse
    {
        $me = $request->user();
        if ($this->isBlockedBetween($me->id, $user->id) || ! $this->areFriends($me->id, $user->id)) {
            return redirect()->route('customer.social.friends')->with('error', 'You must be friends (and not blocked) to chat live.');
        }

        UserChatMessage::where('sender_id', $user->id)->where('receiver_id', $me->id)->where('is_read', false)->update(['is_read' => true]);

        $messages = UserChatMessage::where(fn ($q) => $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
            ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id)))
            ->orderBy('id')
            ->limit(150)
            ->get();

        return view('customer.social.chat', compact('user', 'messages'));
    }

    public function chatPoll(Request $request, User $user): JsonResponse
    {
        $me = $request->user();
        if ($this->isBlockedBetween($me->id, $user->id) || ! $this->areFriends($me->id, $user->id)) {
            return response()->json(['messages' => []], 403);
        }

        UserChatMessage::where('sender_id', $user->id)->where('receiver_id', $me->id)->where('is_read', false)->update(['is_read' => true]);

        $messages = UserChatMessage::where(fn ($q) => $q->where(fn ($sq) => $sq->where('sender_id', $me->id)->where('receiver_id', $user->id))
            ->orWhere(fn ($sq) => $sq->where('sender_id', $user->id)->where('receiver_id', $me->id)))
            ->orderBy('id')
            ->limit(150)
            ->get()
            ->map(fn (UserChatMessage $m) => [
                'id' => $m->id,
                'is_mine' => $m->sender_id === $me->id,
                'message' => $m->message,
                'image_url' => $m->image_url,
                'time' => $m->created_at?->format('h:i A'),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function sendChat(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();
        if ($this->isBlockedBetween($me->id, $user->id) || ! $this->areFriends($me->id, $user->id)) {
            return redirect()->route('customer.social.friends')->with('error', 'Cannot send message to this user.');
        }

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $text = trim((string) ($validated['message'] ?? ''));
        if ($text === '' && ! $request->hasFile('image')) {
            return back()->with('error', 'Write a message or attach a photo.');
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

        UserChatMessage::create([
            'sender_id' => $me->id,
            'receiver_id' => $user->id,
            'message' => $text !== '' ? $text : null,
            'image' => $imagePath,
            'is_read' => false,
        ]);

        return back();
    }
}
