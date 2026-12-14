@extends('layouts.dashboard')
@section('title','Review Driver')
@section('page-title','Review Driver')
@section('sidebar-items') @include('admin.nav') @endsection
@section('content')
<div class="admin-wrap admin-verification-review">
    @include('admin.errors')
    <a class="admin-back" href="{{ route('admin.page','verification') }}"><span class="admin-back-arrow" aria-hidden="true"></span><span data-ar="العودة إلى القائمة" data-en="Back to queue">Back to queue</span></a>
    <section class="admin-card admin-review-application">
        <header class="admin-review-applicant">
            <span class="admin-avatar"><i data-lucide="user"></i></span>
            <div>
                <strong>{{ $driver->user->name }}</strong>
                <div class="admin-review-meta-line">
                    <span class="admin-badge {{ $driver->verification_status }}">{{ $driver->verification_status === 'pending' ? 'Pending Review' : ucfirst($driver->verification_status) }}</span>
                    <span>·</span>
                    <small>Ref: DRV-{{ str_pad($driver->id, 4, '0', STR_PAD_LEFT) }}</small>
                    <span>·</span>
                    <small>Submitted on <time data-admin-date="{{ $driver->created_at->toDateString() }}" datetime="{{ $driver->created_at->toDateString() }}">{{ $driver->created_at->format('M j, Y') }}</time></small>
                </div>
            </div>
        </header>

        <h2 class="admin-review-heading">Submitted Documents</h2>
        @foreach([['ID Document','id'],['Driving License','license']] as $document)
            @php($available = $documentAvailability[$document[1]])
            <div class="admin-document">
                <span class="admin-doc-icon"><i data-lucide="shield"></i></span>
                <span class="admin-document-copy"><strong>{{ $document[0] }}</strong><small>{{ $available ? 'Uploaded' : 'Not uploaded' }}</small></span>
                @if($available)<a class="admin-document-view" target="_blank" rel="noopener" href="{{ route('admin.verification.document', [$driver, $document[1]]) }}">View</a>@endif
                <span class="admin-badge {{ $available ? 'approved' : 'missing' }}">{{ $available ? 'Uploaded' : 'Missing' }}</span>
            </div>
        @endforeach

        @if($driver->verification_note)<p class="admin-note"><strong>Previous note:</strong> {{ $driver->verification_note }}</p>@endif
        @if($driver->verification_status === 'pending')
            <form method="POST" action="{{ route('admin.verification.decide', $driver) }}" class="admin-review-form">
                @csrf
                <label class="admin-review-note-label" for="verification-note"><strong>Rejection Note</strong><small>Required only if rejecting this application.</small></label>
                <textarea id="verification-note" name="note" class="admin-input" rows="3">{{ old('note') }}</textarea>
                @unless($canApprove)<div class="admin-review-warning" role="status"><i data-lucide="circle-alert" aria-hidden="true"></i><span>All required documents must be uploaded before approval.</span></div>@endunless
                <div class="admin-actions">
                    <button class="admin-button-outline danger" name="decision" value="rejected">Reject</button>
                    <button class="admin-button teal" name="decision" value="approved" @disabled(!$canApprove)>Approve</button>
                </div>
            </form>
        @endif
    </section>
</div>
@endsection
