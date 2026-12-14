@extends('layouts.dashboard')
@section('title','Ratings & Reviews')
@section('page-title','Ratings & Reviews')
@section('sidebar-items') @include('admin.nav') @endsection
@section('content')
<div class="admin-wrap admin-ratings">
@include('admin.errors')
<div class="admin-summary-grid">
<div class="admin-summary"><strong>{{ number_format($reviewAverage,1) }}</strong><span class="admin-stars" aria-label="{{ number_format($reviewAverage,1) }} out of 5">@for($i=1;$i<=5;$i++)<i data-lucide="star" class="{{ $i<=round($reviewAverage) ? 'filled' : '' }}"></i>@endfor</span><small>Platform Average</small></div>
<div class="admin-summary"><strong>{{ $reviews->count() }}</strong><small>Total Reviews</small></div>
<div class="admin-summary positive"><strong>{{ $positiveCount }}</strong><small>Positive (4–5★)</small></div>
<div class="admin-summary attention"><strong>{{ $reviews->count()-$positiveCount }}</strong><small>Needs Attention (&lt; 4★)</small></div>
</div>
<div class="admin-review-list">@forelse($reviews as $review)
<section class="admin-card admin-review"><div class="admin-review-head"><div class="admin-review-person">@if($review->driver?->profile_photo_url || $review->driver?->driver_photo_path)<img src="{{ $review->driver->profile_photo_url }}" alt="">@else<span class="admin-avatar"><i data-lucide="user"></i></span>@endif<div><strong data-en="{{ $review->driver?->user?->name }}" data-ar="{{ $review->driver?->user?->name ?: $review->driver?->user?->name }}">{{ $review->driver?->user?->name }}</strong><small>Reviewed by: <span data-en="{{ $review->student?->user?->name }}" data-ar="{{ $review->student?->user?->name ?: $review->student?->user?->name }}">{{ $review->student?->user?->name }}</span></small></div></div><div class="admin-review-meta"><span class="admin-stars" aria-label="{{ $review->rating }} out of 5">@for($i=1;$i<=5;$i++)<i data-lucide="star" class="{{ $i<=$review->rating ? 'filled' : '' }}"></i>@endfor</span><small><time data-admin-date="{{ $review->created_at->toDateString() }}">{{ $review->created_at->format('M j, Y') }}</time></small></div></div><p>{{ $review->comment }}</p></section>
@empty<p class="admin-empty">No reviews yet.</p>@endforelse</div>
</div>
@endsection
