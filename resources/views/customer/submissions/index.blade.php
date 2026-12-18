@extends('customer.layouts.app')

@section('title', 'My Submissions')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">My Task Submissions</h1>
            <p class="text-sm text-slate-500 mt-0.5">Track review status, preview your uploaded screenshots, and resubmit if requested.</p>
        </div>
        <a href="{{ route('customer.tasks.index') }}"
           class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 shadow-sm transition self-start sm:self-auto">
            Browse Tasks →
        </a>
    </div>

    <!-- Status Filter Tabs -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
        <a href="{{ route('customer.submissions.index') }}"
           class="px-3.5 py-2 rounded-full font-semibold whitespace-nowrap border transition {{ $statusFilter === '' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            All ({{ $counts['all'] }})
        </a>
        <a href="{{ route('customer.submissions.index', ['status' => 'pending']) }}"
           class="px-3.5 py-2 rounded-full font-semibold whitespace-nowrap border transition {{ $statusFilter === 'pending' ? 'bg-amber-500 text-white border-amber-500' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Pending / Review ({{ $counts['pending'] }})
        </a>
        <a href="{{ route('customer.submissions.index', ['status' => 'approved']) }}"
           class="px-3.5 py-2 rounded-full font-semibold whitespace-nowrap border transition {{ $statusFilter === 'approved' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Approved ({{ $counts['approved'] }})
        </a>
        <a href="{{ route('customer.submissions.index', ['status' => 'resubmission_required']) }}"
           class="px-3.5 py-2 rounded-full font-semibold whitespace-nowrap border transition {{ $statusFilter === 'resubmission_required' ? 'bg-orange-500 text-white border-orange-500' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Resubmit Needed ({{ $counts['resubmission_required'] }})
        </a>
        <a href="{{ route('customer.submissions.index', ['status' => 'rejected']) }}"
           class="px-3.5 py-2 rounded-full font-semibold whitespace-nowrap border transition {{ $statusFilter === 'rejected' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
            Rejected ({{ $counts['rejected'] }})
        </a>
    </div>

    <!-- Submissions List -->
    @if($submissions->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-500">
            No task submissions found.
            <a href="{{ route('customer.tasks.index') }}" class="text-indigo-600 font-semibold hover:underline">Complete your first task</a>.
        </div>
    @else
        <div class="space-y-4">
            @foreach($submissions as $sub)
                @php
                    $badge = match($sub->status) {
                        'approved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'under_review' => 'bg-sky-50 text-sky-700 border-sky-200',
                        'resubmission_required' => 'bg-orange-50 text-orange-700 border-orange-200',
                        'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                @endphp

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs text-slate-500">{{ $sub->submission_code }}</span>
                                <span class="px-2.5 py-0.5 rounded-full border text-xs font-semibold {{ $badge }}">
                                    {{ str_replace('_', ' ', ucfirst($sub->status)) }}
                                </span>
                                @if($sub->reward_credited)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-semibold">
                                        Credited to Wallet
                                    </span>
                                @endif
                            </div>
                            <h2 class="text-lg font-bold text-slate-900 mt-1">{{ $sub->task?->title ?? 'Deleted Task' }}</h2>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Category: {{ $sub->task?->category?->name ?? 'General' }}
                                • Submitted: {{ $sub->submitted_at?->format('d M Y, h:i A') }}
                                @if($sub->reviewed_at)
                                    • Reviewed: {{ $sub->reviewed_at->format('d M Y, h:i A') }}
                                @endif
                            </div>
                        </div>

                        <div class="text-left sm:text-right shrink-0">
                            <div class="text-xs text-slate-400">{{ $sub->status === 'approved' ? 'Approved Reward' : 'Expected Reward' }}</div>
                            <div class="text-xl font-extrabold {{ $sub->status === 'approved' ? 'text-emerald-600' : 'text-slate-900' }}">
                                ৳{{ number_format((float) ($sub->approved_reward ?? $sub->requested_reward), 2) }}
                            </div>
                        </div>
                    </div>

                    @if($sub->user_notes)
                        <div class="text-xs text-slate-600 bg-slate-50 rounded-xl px-3.5 py-2.5 border border-slate-100">
                            <strong>Your Note:</strong> {{ $sub->user_notes }}
                        </div>
                    @endif

                    @if($sub->rejection_reason)
                        <div class="text-xs text-rose-800 bg-rose-50 rounded-xl px-3.5 py-2.5 border border-rose-200">
                            <strong>Admin Feedback:</strong> {{ $sub->rejection_reason }}
                        </div>
                    @endif

                    <!-- Uploaded Evidence Thumbnails -->
                    @if($sub->evidences->isNotEmpty())
                        <div>
                            <div class="text-xs font-semibold text-slate-500 mb-2">Submitted Proof ({{ $sub->evidences->count() }})</div>
                            <div class="flex flex-wrap gap-3">
                                @foreach($sub->evidences as $ev)
                                    @php $evUrl = asset('storage/'.$ev->file_path); @endphp
                                    @if($ev->evidence_type === 'screenshot')
                                        <button type="button" onclick="openLightbox('{{ $evUrl }}', @js($ev->original_name))"
                                                class="group relative w-28 h-24 rounded-xl overflow-hidden border border-slate-200 hover:border-indigo-400 shadow-sm transition">
                                            <img src="{{ $evUrl }}" alt="{{ $ev->original_name }}" class="w-full h-full object-cover group-hover:scale-105 transition">
                                            <span class="absolute inset-x-0 bottom-0 bg-slate-900/60 text-white text-[10px] py-0.5 text-center">Preview</span>
                                        </button>
                                    @else
                                        <a href="{{ $evUrl }}" target="_blank"
                                           class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 border border-slate-200 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                            📄 {{ $ev->original_name }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Resubmission Form when Admin requests resubmission -->
                    @if($sub->status === 'resubmission_required')
                        <div class="bg-orange-50 border border-orange-200 rounded-xl p-4 space-y-3">
                            <div class="text-xs font-bold text-orange-900">Resubmit Updated Screenshot / Proof</div>
                            <form method="POST" action="{{ route('customer.submissions.resubmit', $sub) }}" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <input type="file" name="evidences[]" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                               {{ $sub->task?->allow_multiple_evidence ? 'multiple' : '' }} required
                                               class="w-full text-xs text-slate-600 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-600 file:text-white hover:file:bg-orange-700">
                                    </div>
                                    <div>
                                        <input type="text" name="user_notes" placeholder="Optional note for Admin..."
                                               class="w-full px-3 py-2 rounded-lg border border-orange-200 bg-white text-xs focus:outline-none focus:ring-2 focus:ring-orange-400">
                                    </div>
                                </div>
                                <button type="submit"
                                        class="px-4 py-2 rounded-lg bg-orange-600 text-white text-xs font-bold hover:bg-orange-700 transition">
                                    Upload & Resubmit for Review
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if($submissions->hasPages())
            <div>{{ $submissions->links() }}</div>
        @endif
    @endif

    <!-- Screenshot Lightbox Modal -->
    <div id="lightboxModal" onclick="closeLightbox()" class="fixed inset-0 z-50 hidden bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="max-w-3xl w-full bg-white rounded-2xl overflow-hidden shadow-2xl" onclick="event.stopPropagation()">
            <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
                <span id="lightboxTitle" class="text-xs font-semibold text-slate-700 truncate">Screenshot Preview</span>
                <div class="flex items-center gap-3">
                    <a id="lightboxOpenLink" href="#" target="_blank" class="text-xs font-semibold text-indigo-600 hover:underline">Open Full Size ↗</a>
                    <button type="button" onclick="closeLightbox()" class="text-slate-400 hover:text-slate-700 font-bold text-lg px-1">&times;</button>
                </div>
            </div>
            <div class="p-4 bg-slate-100 flex items-center justify-center max-h-[80vh] overflow-auto">
                <img id="lightboxImage" src="" alt="Evidence" class="max-h-[72vh] rounded-lg shadow">
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openLightbox(url, title) {
        document.getElementById('lightboxImage').src = url;
        document.getElementById('lightboxTitle').textContent = title || 'Screenshot Preview';
        document.getElementById('lightboxOpenLink').href = url;
        document.getElementById('lightboxModal').classList.remove('hidden');
    }

    function closeLightbox() {
        document.getElementById('lightboxModal').classList.add('hidden');
    }
</script>
@endpush
