@extends('customer.layouts.app')

@section('title', 'Community Feed')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">
    <!-- Top Header & Quick Tabs -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Community Feed</h1>
            <p class="text-xs text-slate-500 mt-0.5">Share updates & photos, like, comment, connect with friends, and chat live.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('customer.social.friends') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">
                👥 Friends & Live Chat
                @if($incomingCount + $unreadChatCount > 0)
                    <span class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[10px]">{{ $incomingCount + $unreadChatCount }}</span>
                @endif
            </a>
        </div>
    </div>

    <!-- Facebook-Style Create Post Composer -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs">
        <form method="POST" action="{{ route('customer.social.posts.create') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div class="flex items-start gap-3">
                @if(auth()->user()->avatar_url)
                    <img src="{{ auth()->user()->avatar_url }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0" alt="">
                @else
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white font-bold flex items-center justify-center shrink-0">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                @endif
                <textarea name="content" rows="3" placeholder="What's on your mind, {{ auth()->user()->name }}?"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none resize-none">{{ old('content') }}</textarea>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer transition">
                    <span>📷 Add Photo</span>
                    <input type="file" name="image" accept="image/*" class="hidden" onchange="document.getElementById('postPhotoName').textContent = this.files[0]?.name || ''">
                </label>
                <span id="postPhotoName" class="text-xs text-emerald-700 font-medium truncate max-w-[180px]"></span>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition">
                    Publish Post
                </button>
            </div>
        </form>
    </div>

    <!-- Posts Feed -->
    @forelse($posts as $post)
        @php $isLiked = in_array($post->id, $likedPostIds, true); @endphp
        <div id="post-{{ $post->id }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($post->user?->avatar_url)
                            <img src="{{ $post->user->avatar_url }}" class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0" alt="">
                        @else
                            <div class="w-10 h-10 rounded-full bg-slate-800 text-white font-bold flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($post->user->name ?? 'U', 0, 1)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex items-center gap-1 font-bold text-sm text-slate-900 truncate">
                                <span>{{ $post->user->name ?? 'User' }}</span>
                                @if($post->user?->kyc_verified)
                                    <span class="text-sky-500 text-xs" title="Verified">✔</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-400">{{ $post->created_at?->diffForHumans() }}</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if($post->user_id === auth()->id())
                            <form method="POST" action="{{ route('customer.social.posts.delete', $post) }}" onsubmit="return confirm('Delete this post?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 hover:underline font-semibold">Delete</button>
                            </form>
                        @elseif($post->user)
                            <form method="POST" action="{{ route('customer.social.block', $post->user) }}" onsubmit="return confirm('Block {{ $post->user->name }}? Their posts and messages will be hidden.')">
                                @csrf
                                <button type="submit" class="text-[11px] text-slate-400 hover:text-rose-600 font-semibold">Block User</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if($post->content)
                    <p class="text-sm text-slate-800 whitespace-pre-line leading-relaxed">{{ $post->content }}</p>
                @endif
            </div>

            @if($post->image_url)
                <div class="bg-slate-50 border-y border-slate-100">
                    <img src="{{ $post->image_url }}" alt="Post image" class="w-full max-h-[480px] object-contain mx-auto">
                </div>
            @endif

            <!-- Action Bar: Like, Comment, Share -->
            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between gap-2 text-xs font-semibold text-slate-600">
                <form method="POST" action="{{ route('customer.social.posts.like', $post) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg {{ $isLiked ? 'bg-rose-50 text-rose-600' : 'hover:bg-slate-100 text-slate-600' }} transition">
                        <span>{{ $isLiked ? '❤️' : '🤍' }}</span>
                        <span>Like ({{ $post->likes_count }})</span>
                    </button>
                </form>

                <span class="inline-flex items-center gap-1 px-3 py-1.5 text-slate-600">
                    💬 Comments ({{ $post->comments_count }})
                </span>

                <form method="POST" action="{{ route('customer.social.posts.share', $post) }}">
                    @csrf
                    <button type="submit" onclick="navigator.clipboard?.writeText('{{ url('/community#post-'.$post->id) }}')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg hover:bg-slate-100 text-slate-600 transition">
                        ↗ Share ({{ $post->shares_count }})
                    </button>
                </form>
            </div>

            <!-- Comments Section -->
            <div class="p-4 bg-slate-50/70 space-y-2.5">
                @foreach($post->comments->reverse() as $c)
                    <div class="flex items-start gap-2.5 text-xs">
                        <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 font-bold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($c->user->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="bg-white border border-slate-200 rounded-xl px-3 py-2 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900">{{ $c->user->name ?? 'User' }}</span>
                                <span class="text-[10px] text-slate-400">{{ $c->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-slate-700 mt-0.5">{{ $c->body }}</p>
                        </div>
                    </div>
                @endforeach

                <form method="POST" action="{{ route('customer.social.posts.comment', $post) }}" class="flex items-center gap-2 pt-1">
                    @csrf
                    <input type="text" name="body" required placeholder="Write a comment..."
                           class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs focus:border-indigo-500 focus:outline-none">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold">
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
@endsection
