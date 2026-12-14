@extends('layouts.dashboard')
@section('title','Admin Dashboard')
@section('page-title','Admin Dashboard')
@section('sidebar-items') @include('admin.nav') @endsection
@section('content')
<div class="admin-wrap">
@include('admin.errors')
<div class="admin-intro"><h1>Platform Overview</h1><p>My Monthly Driver · Najran University</p></div>
<div class="admin-kpis">
@foreach([['students','users','Total Students'],['drivers','car','Total Drivers'],['verified','shield','Verified Drivers'],['active','file-text','Active Subscriptions'],['pending','clock','Pending Verification'],['emergency','triangle-alert','Emergency Cases']] as $item)
<div class="admin-kpi admin-kpi-{{ $item[0] }}"><span class="admin-kpi-icon"><i data-lucide="{{ $item[1] }}"></i></span><span><strong>{{ $counts[$item[0]] }}</strong><small>{{ $item[2] }}</small></span></div>
@endforeach
</div>
<section class="admin-card"><h2>Platform KPIs</h2>@foreach($metrics as $metric) @if($metric['label'] !== 'Avg Driver Response Time')<div class="admin-metric"><div><span>{{ $metric['label'] }}</span><strong>{{ $metric['value'] }}%</strong></div><div class="admin-track"><span style="width:{{ $metric['value'] }}%;background:{{ $metric['color'] }}"></span></div></div>@endif @endforeach</section>
<div class="admin-two"><section class="admin-card"><h2>Recent Subscriptions</h2>@forelse($recent as $sub)<div class="admin-list-row"><span><strong>{{ $sub->reference }}</strong><small>{{ $sub->driver?->user?->name }}</small></span><span><strong>{{ number_format($sub->monthly_price,0) }} SAR</strong><span class="admin-badge {{ $sub->status }}">{{ ucfirst($sub->status) }}</span></span></div>@empty<p class="admin-empty">No subscriptions yet.</p>@endforelse</section><section class="admin-card"><h2>Pending Verifications</h2>@forelse($pending as $driver)<div class="admin-list-row"><span><strong>{{ $driver->user->name }}</strong><small>Submitted {{ $driver->created_at->format('M j, Y') }}</small></span><a class="admin-button" href="{{ route('admin.verification.review',$driver) }}">Review</a></div>@empty<p class="admin-empty">No pending verifications.</p>@endforelse</section></div>
</div>
@endsection
