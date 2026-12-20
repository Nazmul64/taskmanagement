@extends('customer.layouts.app')

@section('title', 'KYC Verification')

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 flex items-center gap-2">
                <span>KYC Identity Verification</span>
                @if($user->kyc_verified)
                    @include('partials.verified-badge')
                @endif
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">Verify your identity using NID, Driving License, Passport, or Student Birth Certificate to get a <strong>Blue Tick Verified Badge</strong>.</p>
        </div>

        <!-- Live KYC Status Card -->
        @if($user->kyc_verified)
            <div class="bg-sky-50 border border-sky-200 rounded-2xl p-6 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-sky-500 text-white flex items-center justify-center text-2xl shrink-0">✓</div>
                <div>
                    <div class="font-bold text-sky-950 text-lg flex items-center gap-1.5">
                        <span>Account Verified — Blue Tick Active</span>
                        @include('partials.verified-badge')
                    </div>
                    <p class="text-xs text-sky-800 mt-0.5">
                        Your identity was verified on {{ $user->kyc_verified_at?->format('d M Y, h:i A') ?? 'N/A' }}. Your Blue Tick badge is displayed across the Website & Mobile App.
                    </p>
                </div>
            </div>
        @elseif($latest && $latest->status === 'pending')
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 space-y-1">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">⏳ Pending Admin Approval</span>
                <h2 class="font-bold text-amber-950 text-lg mt-1">{{ $latest->document_type_label }} Submitted</h2>
                <p class="text-sm text-amber-800">Document #: <span class="font-mono font-semibold">{{ $latest->document_number }}</span> • Once Admin approves your documents, your account will automatically receive the Blue Tick badge.</p>
            </div>
        @else
            @if($latest && $latest->status === 'rejected')
                <div class="bg-rose-50 border border-rose-200 rounded-2xl p-5 text-sm text-rose-900">
                    <strong>Last KYC Submission Rejected:</strong> {{ $latest->rejection_reason ?? 'Please upload clear documents and try again.' }}
                </div>
            @endif

            <!-- Submission Form -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <form method="POST" action="{{ route('customer.kyc.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <!-- Category Tabs -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-800 mb-2">1. Select Verification Category *</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="cursor-pointer border rounded-xl p-3.5 flex items-start gap-2.5 hover:border-indigo-400 transition">
                                <input type="radio" name="applicant_category" value="local" checked onchange="syncDocTypes()" class="mt-1">
                                <div>
                                    <div class="font-bold text-sm text-slate-900">Bangladesh / NID</div>
                                    <div class="text-[11px] text-slate-500">NID Front & Back Part</div>
                                </div>
                            </label>
                            <label class="cursor-pointer border rounded-xl p-3.5 flex items-start gap-2.5 hover:border-indigo-400 transition">
                                <input type="radio" name="applicant_category" value="international" onchange="syncDocTypes()" class="mt-1">
                                <div>
                                    <div class="font-bold text-sm text-slate-900">International</div>
                                    <div class="text-[11px] text-slate-500">Driving License or Passport</div>
                                </div>
                            </label>
                            <label class="cursor-pointer border rounded-xl p-3.5 flex items-start gap-2.5 hover:border-indigo-400 transition">
                                <input type="radio" name="applicant_category" value="student" onchange="syncDocTypes()" class="mt-1">
                                <div>
                                    <div class="font-bold text-sm text-slate-900">Student</div>
                                    <div class="text-[11px] text-slate-500">Birth Certificate</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">2. Document Type *</label>
                            <select name="document_type" id="kycDocType" onchange="updateBackReq()" required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                                <option value="nid">National ID (NID)</option>
                                <option value="driving_license">Driving License</option>
                                <option value="passport">Passport</option>
                                <option value="birth_certificate">Birth Certificate</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name (As on Document) *</label>
                            <input type="text" name="full_name" value="{{ old('full_name', $user->name) }}" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Document Number (NID / License / Passport / Birth Cert #) *</label>
                        <input type="text" name="document_number" value="{{ old('document_number') }}" required
                               placeholder="Enter exact document number"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="border border-dashed border-slate-300 rounded-xl p-4 bg-slate-50 space-y-2">
                            <label class="block text-xs font-bold text-slate-800" id="frontLabel">NID Front Part Image *</label>
                            <input type="file" name="front_image" accept=".jpg,.jpeg,.png,.webp,.pdf" required onchange="previewKyc(this, 'frontPreview')"
                                   class="w-full text-xs text-slate-600">
                            <img id="frontPreview" class="hidden max-h-40 rounded-lg border border-slate-200 mt-2">
                        </div>

                        <div class="border border-dashed border-slate-300 rounded-xl p-4 bg-slate-50 space-y-2" id="backUploadBox">
                            <label class="block text-xs font-bold text-slate-800" id="backLabel">NID Back Part Image *</label>
                            <input type="file" name="back_image" id="backImageInput" accept=".jpg,.jpeg,.png,.webp,.pdf" onchange="previewKyc(this, 'backPreview')"
                                   class="w-full text-xs text-slate-600">
                            <img id="backPreview" class="hidden max-h-40 rounded-lg border border-slate-200 mt-2">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold shadow-sm transition">
                        Submit KYC for Blue Tick Verification
                    </button>
                </form>
            </div>
        @endif

        @if($submissions->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 font-bold text-sm text-slate-900">Submission History</div>
                <div class="divide-y divide-slate-100 text-xs">
                    @foreach($submissions as $sub)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-900">{{ $sub->document_type_label }} — <span class="font-mono">{{ $sub->document_number }}</span></div>
                                <div class="text-slate-500">{{ $sub->created_at?->format('d M Y, h:i A') }}</div>
                                @if($sub->rejection_reason)
                                    <div class="text-rose-600 mt-0.5">Reason: {{ $sub->rejection_reason }}</div>
                                @endif
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $sub->status === 'approved' ? 'bg-sky-100 text-sky-700' : ($sub->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                {{ ucfirst($sub->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
function syncDocTypes() {
    const cat = document.querySelector('input[name="applicant_category"]:checked')?.value || 'local';
    const sel = document.getElementById('kycDocType');
    if (cat === 'local') sel.value = 'nid';
    if (cat === 'international' && (sel.value === 'nid' || sel.value === 'birth_certificate')) sel.value = 'passport';
    if (cat === 'student') sel.value = 'birth_certificate';
    updateBackReq();
}

function updateBackReq() {
    const doc = document.getElementById('kycDocType').value;
    const frontLabel = document.getElementById('frontLabel');
    const backLabel = document.getElementById('backLabel');
    const backInput = document.getElementById('backImageInput');

    if (doc === 'nid') {
        frontLabel.textContent = 'NID Front Part Image *';
        backLabel.textContent = 'NID Back Part Image * (Required)';
        backInput.required = true;
    } else if (doc === 'driving_license') {
        frontLabel.textContent = 'Driving License Front Image *';
        backLabel.textContent = 'Driving License Back Image (Optional)';
        backInput.required = false;
    } else if (doc === 'passport') {
        frontLabel.textContent = 'Passport Information Page Image *';
        backLabel.textContent = 'Additional Page / Selfie (Optional)';
        backInput.required = false;
    } else {
        frontLabel.textContent = 'Birth Certificate Image *';
        backLabel.textContent = 'Student ID / Back Image (Optional)';
        backInput.required = false;
    }
}

function previewKyc(input, imgId) {
    if (!input.files || !input.files[0] || !input.files[0].type.startsWith('image/')) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById(imgId);
        img.src = e.target.result;
        img.classList.remove('hidden');
    };
    reader.readAsDataURL(input.files[0]);
}

updateBackReq();
</script>
@endpush
