@extends('admin.layouts.app')

@section('title', 'Community Posts Moderation')
@section('header', 'Community Posts & Social Settings')

@section('content')
<!-- Admin ON/OFF Toggles for User Posting & Image Posting -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
    <form method="POST" action="{{ route('admin.social_posts.settings') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        @csrf
        <div class="space-y-2.5">
            <h3 class="text-sm font-bold text-slate-900">Social Media Posting Controls (App & Website)</h3>
            <div class="flex flex-wrap gap-6 text-sm">
                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="social_posts_enabled" value="1" @checked($settings->social_posts_enabled ?? true)
                           class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="font-semibold text-slate-800">Allow Users to Create Posts (Unlimited Text)</span>
                </label>

                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="social_image_posts_enabled" value="1" @checked($settings->social_image_posts_enabled ?? true)
                           class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="font-semibold text-slate-800">Allow Image / Photo Upload in Posts</span>
                </label>
            </div>
            <p class="text-xs text-slate-500">
                ইমেজ অপশন বন্ধ রাখলে কাস্টমাররা শুধু আনলিমিটেড টেক্সট পোস্ট করতে পারবে; চালু রাখলে টেক্সট + ইমেজ দুটোই পোস্ট করতে পারবে।
            </p>
        </div>

        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shrink-0 shadow-xs">
            Save Posting Settings
        </button>
    </form>
</div>

<!-- Search & Total -->
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="text-sm font-semibold text-slate-700">All User Posts ({{ $posts->total() }})</div>
    <form method="GET" action="{{ route('admin.social_posts.index') }}" class="flex items-center gap-2">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search post text or user..."
               class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs focus:border-indigo-500 focus:outline-none">
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-xs font-semibold">Search</button>
    </form>
</div>

<!-- Posts Table -->
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">User</th>
                <th class="px-4 py-3">Post Content & Image</th>
                <th class="px-4 py-3">Engagement</th>
                <th class="px-4 py-3">Posted At</th>
                <th class="px-4 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($posts as $post)
                <tr>
                    <td class="px-4 py-3 align-top">
                        <div class="font-semibold text-slate-900">{{ $post->user->name ?? 'Deleted User' }}</div>
                        <div class="text-xs text-slate-500">{{ $post->user->phone ?? $post->user->email ?? '' }}</div>
                    </td>
                    <td class="px-4 py-3 align-top max-w-md">
                        @if($post->content)
                            <p class="text-slate-800 whitespace-pre-line text-xs leading-relaxed">{{ $post->content }}</p>
                        @endif
                        @if($post->image_url)
                            <a href="{{ $post->image_url }}" target="_blank" class="inline-block mt-2">
                                <img src="{{ $post->image_url }}" alt="Post photo" class="h-24 rounded-lg border border-slate-200 object-cover">
                            </a>
                        @endif
                        @if($post->sharedPost)
                            <div class="mt-2 p-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-600">
                                <strong>Shared post from {{ $post->sharedPost->user->name ?? 'User' }}:</strong>
                                {{ \Illuminate\Support\Str::limit($post->sharedPost->content ?? '[Photo]', 90) }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 align-top text-xs text-slate-600 whitespace-nowrap">
                        <div>❤️ {{ $post->likes_count }} Likes</div>
                        <div>💬 {{ $post->comments_count }} Comments</div>
                        <div>↗ {{ $post->shares_count }} Shares</div>
                        @if(($post->reports_count ?? 0) > 0)
                            <div class="mt-1 inline-block px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[11px]">
                                🚩 {{ $post->reports_count }} Report(s)
                            </div>
                            <div class="text-[10px] text-rose-600 mt-0.5 max-w-[160px] whitespace-normal">
                                {{ $post->reports->pluck('reason')->unique()->implode(', ') }}
                            </div>
                        @endif
                    </td>
                    <td class="px-4 py-3 align-top text-xs text-slate-500 whitespace-nowrap">
                        {{ $post->created_at?->format('d M Y, h:i A') }}
                    </td>
                    <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                        <button type="button"
                                onclick='openEditPostModal(@json(["id" => $post->id, "content" => $post->content ?? "", "image_url" => $post->image_url ?? ""]))'
                                class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
                            Edit
                        </button>
                        <form method="POST" action="{{ route('admin.social_posts.destroy', $post) }}" class="inline" onsubmit="return confirm('Permanently delete this user post?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No community posts yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $posts->links() }}</div>
</div>

<!-- Edit Post Modal -->
<div id="editPostModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-slate-900">Edit / Modify User Post</h3>
            <button type="button" onclick="document.getElementById('editPostModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 text-xl font-bold">&times;</button>
        </div>
        <form id="editPostForm" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Post Content</label>
                <textarea id="editPostContent" name="content" rows="4" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
            </div>
            <div id="adminEditImgPreviewWrap" class="hidden space-y-2">
                <label class="block text-xs font-semibold text-slate-700">Current Photo</label>
                <img id="adminEditImgPreview" src="" alt="Post photo" class="w-full max-h-52 object-contain bg-slate-50 rounded-xl border border-slate-200 p-1">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Replace Photo (Optional)</label>
                <input type="file" name="image" accept="image/*" onchange="previewAdminEditFile(this)" class="w-full text-xs text-slate-600">
            </div>
            <label id="removeImgWrap" class="hidden inline-flex items-center gap-2 text-xs text-rose-600 font-semibold cursor-pointer">
                <input type="checkbox" id="removeImgCheckbox" name="remove_image" value="1" class="rounded border-slate-300 text-rose-600">
                <span>Remove existing photo from this post</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('editPostModal').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold">Cancel</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditPostModal(post) {
    document.getElementById('editPostForm').action = `/admin/social-posts/${post.id}`;
    document.getElementById('editPostContent').value = post.content || '';
    const wrap = document.getElementById('removeImgWrap');
    const previewWrap = document.getElementById('adminEditImgPreviewWrap');
    const previewImg = document.getElementById('adminEditImgPreview');
    const removeCb = document.getElementById('removeImgCheckbox');
    if (removeCb) removeCb.checked = false;

    if (post.image_url) {
        previewImg.src = post.image_url;
        previewWrap.classList.remove('hidden');
        wrap.classList.remove('hidden');
    } else {
        previewImg.src = '';
        previewWrap.classList.add('hidden');
        wrap.classList.add('hidden');
    }
    document.getElementById('editPostModal').classList.remove('hidden');
}

function previewAdminEditFile(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById('adminEditImgPreview').src = e.target.result;
            document.getElementById('adminEditImgPreviewWrap').classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
