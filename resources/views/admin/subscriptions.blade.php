@extends('layouts.dashboard')
@section('title','Subscriptions')
@section('page-title','Subscriptions')
@section('sidebar-items') @include('admin.nav') @endsection
@section('content')
<div class="admin-wrap">
@include('admin.errors')
<form method="GET" class="admin-filters" data-admin-filters>
<select class="admin-input" name="status" aria-label="Status"><option value="">All Statuses</option>@foreach(['pending','accepted','active','completed','cancelled','rejected'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select>
<input type="month" class="admin-input" name="month" value="{{ request('month') }}" aria-label="Month"><button class="admin-button-outline">Filter</button>
</form>
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>ID</th><th>Student</th><th>Driver</th><th>Period</th><th>Price</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($subscriptions as $sub)
<tr><td>{{ $sub->reference }}</td><td><span data-en="{{ $sub->student?->user?->name }}" data-ar="{{ $sub->student?->user?->name ?: $sub->student?->user?->name }}">{{ $sub->student?->user?->name }}</span></td><td><span data-en="{{ $sub->driver?->user?->name }}" data-ar="{{ $sub->driver?->user?->name ?: $sub->driver?->user?->name }}">{{ $sub->driver?->user?->name }}</span></td><td><time data-admin-range="{{ $sub->start_date->toDateString() }}|{{ $sub->end_date->toDateString() }}">{{ $sub->start_date->format('M j') }} – {{ $sub->end_date->format('M j, Y') }}</time></td><td><strong>{{ number_format($sub->monthly_price,0) }} <span>SAR</span></strong></td><td><span class="admin-badge {{ $sub->payment?->status ?? 'missing' }}">{{ ucfirst($sub->payment?->status ?? 'None') }}</span></td><td><span class="admin-badge {{ $sub->status }}">{{ ucfirst($sub->status) }}</span></td><td><button type="button" class="admin-button-outline" onclick="document.getElementById('sub-{{ $sub->id }}').showModal()">View</button></td></tr>
<dialog id="sub-{{ $sub->id }}" class="admin-dialog admin-sub-dialog">
<div class="admin-dialog-head"><h2>Subscription Details</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Close"><i data-lucide="x"></i></button></div>
<div class="admin-sub-body">
@if($sub->pricing_snapshot)
<section class="ai-price-audit">
@include('pricing.stored-contract',['subscription'=>$sub])
<p><span data-ar="إصدار النموذج" data-en="Model version">Model version</span>: <b dir="ltr">{{ $sub->pricing_snapshot['model_version'] }}</b></p>
<p><span data-ar="إصدار سياسة التكلفة" data-en="Cost policy version">Cost policy version</span>: <b dir="ltr">{{ $sub->pricing_snapshot['policy_version'] }}</b></p>
<p><span data-ar="تاريخ الحساب" data-en="Calculated at">Calculated at</span>: {{ $sub->priced_at }}</p>
<p><span data-ar="الحد الاقتصادي التقديري" data-en="Estimated economic minimum">Estimated economic minimum</span>: {{ $sub->pricing_snapshot['minimum_students'] }} / {{ $sub->pricing_snapshot['passenger_capacity'] }}</p>
</section>@endif
<div class="admin-sub-reference"><span>{{ $sub->reference }}</span><span class="admin-badge {{ $sub->status }}"><i data-lucide="circle-check"></i>{{ ucfirst($sub->status) }}</span></div>
<div class="admin-sub-driver">@if($sub->driver?->profile_photo_url || $sub->driver?->driver_photo_path)<img loading="lazy" decoding="async" src="{{ $sub->driver->profile_photo_url }}" alt="">@else<span class="admin-avatar"><i data-lucide="user"></i></span>@endif<div><small>Driver</small><strong data-en="{{ $sub->driver?->user?->name }}" data-ar="{{ $sub->driver?->user?->name ?: $sub->driver?->user?->name }}">{{ $sub->driver?->user?->name }}</strong><small><span data-en="{{ $sub->driver?->vehicle_model }}" data-ar="{{ $sub->driver?->vehicle_model ?: $sub->driver?->vehicle_model }}">{{ $sub->driver?->vehicle_model }}</span> · {{ $sub->driver?->vehicle_year }}</small></div></div>
<div class="admin-sub-grid"><div class="admin-info"><small>Student</small><strong data-en="{{ $sub->student?->user?->name }}" data-ar="{{ $sub->student?->user?->name ?: $sub->student?->user?->name }}">{{ $sub->student?->user?->name }}</strong></div><div class="admin-info"><small>Period</small><strong><time data-admin-range="{{ $sub->start_date->toDateString() }}|{{ $sub->end_date->toDateString() }}">{{ $sub->start_date->format('M j') }} – {{ $sub->end_date->format('M j, Y') }}</time></strong></div><div class="admin-info"><small>Price</small><strong>{{ number_format($sub->monthly_price,0) }} <span>SAR</span></strong></div><div class="admin-info"><small>Payment</small><span class="admin-badge {{ $sub->payment?->status ?? 'missing' }}"><i data-lucide="circle-check"></i>{{ ucfirst($sub->payment?->status ?? 'None') }}</span></div></div>
</div>
<div class="admin-dialog-foot"><button type="button" class="admin-button" onclick="this.closest('dialog').close()">Close</button></div>
</dialog>
@empty<tr><td colspan="8">No subscriptions found.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pagination',['records'=>$subscriptions])
</div>
@endsection
