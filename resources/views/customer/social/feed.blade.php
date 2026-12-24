@extends('customer.layouts.app')

@section('title', 'Community Feed')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">
    <!-- Top Header & Quick Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Community Feed</h1>
            <p class="text-xs text-slate-500 mt-0.5">Post updates, like, comment, share to your feed, add friends & chat live.</p>
        </div>
        <a href="{{ route('customer.social.friends') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition">
            👥 Friends & Live Chat
            @if($incomingCount + $unreadChatCount > 0)
                <span class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px]">{{ $incomingCount + $unreadChatCount }}</span>
            @endif
        </a>
    </div>

    <!-- Facebook-Style Create Post Composer (Controlled by Admin ON/OFF Toggles) -->
    @if($socialPostsEnabled)
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
            <form method="POST" action="{{ route('customer.social.posts.create') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div class="flex items-start gap-3">
                    @if(auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0" alt="">
                    @else
                        <div class="w-10 h-10 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <textarea name="content" rows="2" placeholder="What's on your mind, {{ auth()->user()->name }}?"
                        class="w-full rounded-2xl border border-slate-200 bg-slate-100 focus:bg-white px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none resize-none">{{ old('content') }}</textarea>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                    @if($socialImagePostsEnabled)
                        <label class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold cursor-pointer transition">
                            <span>🖼 Photo</span>
                            <input type="file" name="image" accept="image/*" class="hidden" onchange="document.getElementById('postPhotoName').textContent = this.files[0]?.name || ''">
                        </label>
                        <span id="postPhotoName" class="text-xs text-emerald-700 font-medium truncate max-w-[180px]"></span>
                    @else
                        <span class="text-[11px] text-slate-400">Text-only mode enabled by Admin</span>
                    @endif
                    <button type="submit" class="px-6 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition">
                        Post
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-800 font-medium text-center">
            Creating new posts is currently paused by Admin. You can still browse, like, comment, and chat!
        </div>
    @endif

    <!-- Posts Feed -->
    @forelse($posts as $post)
        @php $isLiked = in_array($post->id, $likedPostIds, true); @endphp
        <div id="post-{{ $post->id }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($post->user?->avatar_url)
                            <img src="{{ $post->user->avatar_url }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0" alt="">
                        @else
                            <div class="w-10 h-10 rounded-full bg-slate-900 text-white font-bold flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($post->user->name ?? 'U', 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex items-center gap-1 font-bold text-sm text-slate-900 truncate">
                                <span>{{ $post->user->name ?? 'User' }}</span>
                                @if($post->user?->kyc_verified)
                                    <span class="text-sky-500 text-xs" title="Verified">✔</span>
                                @endif
                                @if($post->sharedPost)
                                    <span class="text-xs font-normal text-slate-500">shared a post</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-400">{{ $post->created_at?->diffForHumans() }} • 🌐 Public</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 text-xs">
                        @if($post->user_id === auth()->id())
                            <button type="button" onclick='openWebEditPost(@json(["id" => $post->id, "content" => $post->content ?? "", "image_url" => $post->image_url ?? ""]))' class="text-blue-600 hover:underline font-semibold">Edit</button>
                            <form method="POST" action="{{ route('customer.social.posts.delete', $post) }}" onsubmit="return confirm('Delete this post?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline font-semibold">Delete</button>
                            </form>
                        @elseif($post->user)
                            <button type="button" onclick="openWebReportPost({{ $post->id }})" class="text-[11px] text-amber-600 hover:underline font-semibold">Report</button>
                            <form method="POST" action="{{ route('customer.social.block', $post->user) }}" onsubmit="return confirm('Block {{ $post->user->name }}?')">
                                @csrf
                                <button type="submit" class="text-[11px] text-slate-400 hover:text-rose-600 font-semibold">Block</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if($post->content)
                    <p class="text-[15px] text-slate-800 whitespace-pre-line leading-relaxed">{{ $post->content }}</p>
                @endif

                <!-- Embedded Shared Post Card (Facebook Repost Style) -->
                @if($post->sharedPost)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 overflow-hidden">
                        <div class="p-3 space-y-2">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-slate-800 text-white text-xs font-bold flex items-center justify-center">
                                    {{ strtoupper(substr($post->sharedPost->user->name ?? 'U', 0, 1)) }}
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-slate-900">{{ $post->sharedPost->user->name ?? 'Member' }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $post->sharedPost->created_at?->diffForHumans() }}</div>
                                </div>
                            </div>
                            @if($post->sharedPost->content)
                                <p class="text-xs text-slate-700 whitespace-pre-line">{{ $post->sharedPost->content }}</p>
                            @endif
                        </div>
                        @if($post->sharedPost->image_url)
                            <img src="{{ $post->sharedPost->image_url }}" class="w-full max-h-72 object-cover border-t border-slate-200" alt="">
                        @endif
                    </div>
                @endif
            </div>

            @if($post->image_url)
                <div class="bg-slate-50 border-y border-slate-100">
                    <img src="{{ $post->image_url }}" alt="Post image" class="w-full max-h-[500px] object-contain mx-auto">
                </div>
            @endif

            <!-- Facebook-Style Counts Row -->
            <div class="px-4 py-2 flex items-center justify-between text-xs text-slate-500 border-b border-slate-100">
                <span>{{ $post->likes_count > 0 ? '👍❤️ '.$post->likes_count : 'Be the first to like' }}</span>
                <span>{{ $post->comments_count }} comments • {{ $post->shares_count }} shares</span>
            </div>

            <!-- Action Bar: Like, Comment, Share -->
            <div class="px-2 py-1.5 border-b border-slate-100 grid grid-cols-3 gap-1 text-xs font-bold text-slate-600">
                <form method="POST" action="{{ route('customer.social.posts.like', $post) }}">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded-lg {{ $isLiked ? 'bg-blue-50 text-blue-600' : 'hover:bg-slate-100 text-slate-600' }} transition">
                        {{ $isLiked ? '❤️ Liked' : '👍 Like' }}
                    </button>
                </form>

                <button type="button" onclick="document.getElementById('comment-input-{{ $post->id }}')?.focus()"
                        class="w-full py-2 rounded-lg hover:bg-slate-100 text-slate-600 transition">
                    💬 Comment
                </button>

                <button type="button" onclick='openWebShareModal(@json(["id" => $post->id, "url" => url("/community#post-".$post->id), "text" => \Illuminate\Support\Str::limit($post->content ?? "Check out this post!", 120)]))'
                        class="w-full py-2 rounded-lg hover:bg-slate-100 text-slate-600 transition">
                    ↗ Share
                </button>
            </div>

            <!-- Comments Section (Only Author Can Edit/Delete Their Own Comment) -->
            <div class="p-4 bg-slate-50/70 space-y-2.5">
                @foreach($post->comments->reverse() as $c)
                    <div class="flex items-start gap-2.5 text-xs">
                        <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($c->user->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl px-3.5 py-2 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900">{{ $c->user->name ?? 'User' }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] text-slate-400">{{ $c->created_at?->diffForHumans() }}</span>
                                    @if($c->user_id === auth()->id())
                                        <button type="button" onclick='openWebEditComment(@json(["id" => $c->id, "body" => $c->body]))' class="text-[11px] text-blue-600 hover:underline font-semibold">Edit</button>
                                        <form method="POST" action="{{ route('customer.social.comments.delete', $c) }}" class="inline" onsubmit="return confirm('Delete your comment?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[11px] text-rose-600 hover:underline font-semibold">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <p class="text-slate-700 mt-0.5">{{ $c->body }}</p>
                        </div>
                    </div>
                @endforeach

                <form method="POST" action="{{ route('customer.social.posts.comment', $post) }}" class="flex items-center gap-2 pt-1">
                    @csrf
                    <input id="comment-input-{{ $post->id }}" type="text" name="body" required placeholder="Write a comment..."
                           class="flex-1 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs focus:border-blue-500 focus:outline-none">
                    <button type="submit" class="px-4 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">
                        Send
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400 text-sm">
            No community posts yet. Be the first to share something!
        </div>
    @endforelse

    <div>{{ $posts->links() }}</div>
</div>

<!-- Edit Own Post Modal -->
<div id="webEditPostModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3 shadow-xl">
        <h3 class="font-bold text-slate-900">Edit Your Post</h3>
        <form id="webEditPostForm" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @method('PUT')
            <textarea id="webEditPostContent" name="content" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            <div id="webEditPostImgBox" class="hidden space-y-2">
                <img id="webEditPostImgPreview" src="" alt="" class="w-full max-h-44 object-cover rounded-xl border border-slate-200">
                <label class="inline-flex items-center gap-2 text-xs text-rose-600 font-semibold cursor-pointer">
                    <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-rose-600">
                    <span>Remove existing photo</span>
                </label>
            </div>
            @if($socialImagePostsEnabled)
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Change / Add Photo (Optional)</label>
                    <input type="file" name="image" accept="image/*" class="w-full text-xs text-slate-600">
                </div>
            @endif
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('webEditPostModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 text-white text-xs font-bold">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Own Comment Modal -->
<div id="webEditCommentModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3 shadow-xl">
        <h3 class="font-bold text-slate-900">Edit Your Comment</h3>
        <form id="webEditCommentForm" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <input id="webEditCommentBody" type="text" name="body" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('webEditCommentModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 text-white text-xs font-bold">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Facebook-Style Share Modal -->
<div id="webShareModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Share Post</h3>
            <button type="button" onclick="document.getElementById('webShareModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
        </div>
        <form id="webRepostForm" method="POST" class="space-y-3">
            @csrf
            <input type="hidden" name="repost_to_feed" value="1">
            <textarea name="caption" rows="2" placeholder="Say something about this post (optional)..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">
                🔁 Share Now to Community Feed
            </button>
        </form>
        <div class="border-t border-slate-100 pt-3 grid grid-cols-2 gap-2 text-xs font-bold">
            <a id="shareWa" target="_blank" class="py-2 rounded-xl bg-emerald-50 text-emerald-700 text-center hover:bg-emerald-100">WhatsApp</a>
            <a id="shareFb" target="_blank" class="py-2 rounded-xl bg-blue-50 text-blue-700 text-center hover:bg-blue-100">Facebook</a>
            <a id="shareTg" target="_blank" class="py-2 rounded-xl bg-sky-50 text-sky-700 text-center hover:bg-sky-100">Telegram</a>
            <button type="button" id="shareCopyBtn" class="py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200">Copy Link</button>
        </div>
    </div>
</div>

<!-- Report Post Modal -->
<div id="webReportPostModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3 shadow-xl">
        <h3 class="font-bold text-slate-900">Report Post</h3>
        <form id="webReportPostForm" method="POST" class="space-y-3">
            @csrf
            <select name="reason" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="Spam or misleading">Spam or misleading</option>
                <option value="Harassment or hate speech">Harassment or hate speech</option>
                <option value="Inappropriate or offensive content">Inappropriate or offensive content</option>
                <option value="False information">False information</option>
                <option value="Other">Other</option>
            </select>
            <textarea name="details" rows="2" placeholder="Optional details..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('webReportPostModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-rose-600 text-white text-xs font-bold">Submit Report</button>
            </div>
        </form>
    </div>
</div>

<script>
function openWebReportPost(postId) {
    document.getElementById('webReportPostForm').action = `/community/posts/${postId}/report`;
    document.getElementById('webReportPostModal').classList.remove('hidden');
}
function openWebEditPost(post) {
    document.getElementById('webEditPostForm').action = `/community/posts/${post.id}`;
    document.getElementById('webEditPostContent').value = post.content || '';
    const box = document.getElementById('webEditPostImgBox');
    const img = document.getElementById('webEditPostImgPreview');
    if (post.image_url) {
        img.src = post.image_url;
        box.classList.remove('hidden');
    } else {
        box.classList.add('hidden');
    }
    document.getElementById('webEditPostModal').classList.remove('hidden');
}
function openWebEditComment(c) {
    document.getElementById('webEditCommentForm').action = `/community/comments/${c.id}`;
    document.getElementById('webEditCommentBody').value = c.body || '';
    document.getElementById('webEditCommentModal').classList.remove('hidden');
}
function openWebShareModal(data) {
    document.getElementById('webRepostForm').action = `/community/posts/${data.id}/share`;
    const encUrl = encodeURIComponent(data.url);
    const encText = encodeURIComponent(data.text + ' ' + data.url);
    document.getElementById('shareWa').href = `https://wa.me/?text=${encText}`;
    document.getElementById('shareFb').href = `https://www.facebook.com/sharer/sharer.php?u=${encUrl}`;
    document.getElementById('shareTg').href = `https://t.me/share/url?url=${encUrl}&text=${encodeURIComponent(data.text)}`;
    document.getElementById('shareCopyBtn').onclick = () => {
        navigator.clipboard?.writeText(data.url);
        document.getElementById('webShareModal').classList.add('hidden');
    };
    document.getElementById('webShareModal').classList.remove('hidden');
}
</script>
@endsection
