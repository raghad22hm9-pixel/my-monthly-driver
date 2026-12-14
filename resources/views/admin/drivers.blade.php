@extends('layouts.dashboard')
@section('title','Drivers')
@section('page-title','Drivers')
@section('sidebar-items') @include('admin.nav') @endsection
@section('content')
<div class="admin-wrap">
@include('admin.errors')
@include('admin.filters')
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Driver</th><th>Location</th><th>Vehicle</th><th>Rating</th><th>Verification</th><th>Status</th><th>Subs</th><th>Action</th></tr></thead><tbody>
@forelse($drivers as $driver)
<tr><td><span class="admin-name">@if($driver->driver_photo_path || $driver->profile_photo_url)<img loading="lazy" decoding="async" class="admin-table-photo" src="{{ $driver->profile_photo_url }}" alt="">@else<span class="admin-avatar"><i data-lucide="user"></i></span>@endif<span data-ar="{{ $driver->user->name ?: $driver->user->name }}" data-en="{{ $driver->user->name }}">{{ $driver->user->name }}</span></span></td><td>{{ $driver->service_area }}</td><td>{{ $driver->vehicle_model }} · {{ $driver->vehicle_year }}</td><td><span class="admin-rating-small"><i data-lucide="star"></i>{{ number_format((float)$driver->rating,1) }}</span></td><td><span class="admin-badge {{ $driver->verification_status }}">{{ $driver->verification_status === 'approved' ? 'Verified' : ucfirst($driver->verification_status) }}</span></td><td><span class="admin-badge {{ $driver->is_available ? 'active' : 'missing' }}">{{ $driver->is_available ? 'Available' : 'Unavailable' }}</span></td><td>{{ $driver->subscriptions_count }}</td><td><button type="button" class="admin-button-outline" onclick="document.getElementById('driver-{{ $driver->id }}').showModal()">View</button></td></tr>
<dialog id="driver-{{ $driver->id }}" class="admin-dialog admin-driver-dialog">
<div class="admin-dialog-head"><h2>Driver Details</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Close"><i data-lucide="x"></i></button></div>
<div class="admin-driver-body">
<div class="admin-driver-profile">@if($driver->driver_photo_path || $driver->profile_photo_url)<img loading="lazy" decoding="async" src="{{ $driver->profile_photo_url }}" alt="">@else<span class="admin-avatar"><i data-lucide="user"></i></span>@endif<div><strong data-ar="{{ $driver->user->name ?: $driver->user->name }}" data-en="{{ $driver->user->name }}">{{ $driver->user->name }}</strong><div class="admin-driver-meta"><span class="admin-rating-small"><i data-lucide="star"></i>{{ number_format((float)$driver->rating,1) }}</span><span class="admin-badge {{ $driver->verification_status }}"><i data-lucide="shield"></i>{{ $driver->verification_status === 'approved' ? 'Verified' : ucfirst($driver->verification_status) }}</span></div></div></div>
<div class="admin-driver-info"><i data-lucide="car"></i><div><small>Vehicle</small><strong><span data-ar="{{ $driver->vehicle_model ?: $driver->vehicle_model }}" data-en="{{ $driver->vehicle_model }}">{{ $driver->vehicle_model }}</span> · {{ $driver->vehicle_year }}</strong></div></div>
<div class="admin-driver-info"><i data-lucide="map-pin"></i><div><small>Service Area</small><strong data-ar="{{ $driver->service_area ?: $driver->service_area }}" data-en="{{ $driver->service_area }}">{{ $driver->service_area }}</strong></div></div>
<div class="admin-driver-info"><i data-lucide="car"></i><div><small data-ar="فئة تسعير المركبة" data-en="Vehicle pricing profile">Vehicle pricing profile</small><strong>{{ $driver->vehicle?->pricing_profile_id ? app(\App\Services\SubscriptionPricing::class)->profileName($driver->vehicle->pricing_profile_id) : '—' }}</strong></div></div>
<div class="admin-driver-info"><i data-lucide="circle-check"></i><div><small>Availability</small><strong>{{ $driver->is_available ? 'Available' : 'Unavailable' }}</strong></div></div>
</div>
<div class="admin-dialog-foot"><button type="button" class="admin-button" onclick="this.closest('dialog').close()">Close</button></div>
</dialog>
@empty<tr><td colspan="8">No drivers found.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pagination',['records'=>$drivers])
</div>
@endsection
