@extends('admin.layouts.app')

@section('title', 'KYC Verification Requests')
@section('header', 'KYC Verification & Blue Tick Approvals')

@section('content')
<div class="flex flex-wrap gap-2">
    @foreach (['all' => 'All', 'pending' => 'Pending Review', 'approved' => 'Approved (Blue Tick)', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('admin.kyc.index', ['status' => $key]) }}"
           class="px-4 py-2 rounded-lg text-xs font-semibold border {{ $status === $key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' }}">
            {{ $label }} ({{ $counts[$key] ?? 0 }})
        </a>
    @endforeach
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-4 py-3">User</th>
                <th class="px-4 py-3">Category / Document</th>
                <th class="px-4 py-3">Document #</th>
                <th class="px-4 py-3">Submitted</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($submissions as $kyc)
                <tr class="hover:bg-slate-50/60">
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900 flex items-center gap-1">
                            <span>{{ $kyc->user?->name }}</span>
                            @if($kyc->user?->kyc_verified)
                                @include('partials.verified-badge')
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">{{ $kyc->user?->email }} • {{ $kyc->user?->country }} ({{ $kyc->user?->preferred_currency }})</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="font-medium text-slate-800">{{ $kyc->document_type_label }}</div>
                        <div class="text-xs text-slate-500 capitalize">{{ $kyc->applicant_category }}</div>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $kyc->document_number }}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ $kyc->created_at?->format('d M Y, h:i A') }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $kyc->status === 'approved' ? 'bg-sky-100 text-sky-700' : ($kyc->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                            {{ ucfirst($kyc->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.kyc.show', $kyc) }}"
                           class="inline-flex items-center px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">
                            Review Docs →
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-slate-400">No KYC submissions found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div>{{ $submissions->links() }}</div>
@endsection
