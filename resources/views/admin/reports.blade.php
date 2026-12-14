@extends('layouts.dashboard')
@section('title','Reports')
@section('page-title','Reports')
@section('sidebar-items') @include('admin.nav') @endsection
@section('content')
<div class="admin-wrap admin-reports">
@include('admin.errors')
<div class="admin-report-grid">
@foreach($metrics as $metric)
<article class="admin-card admin-report-card">
<h2>{{ $metric['label'] }}</h2>
<strong class="admin-report-value">{{ $metric['value'] }}%</strong>
<div class="admin-report-trend {{ $metric['delta'] < 0 ? 'down' : 'up' }}"><i data-lucide="{{ $metric['delta'] < 0 ? 'trending-down' : 'trending-up' }}"></i><span>{{ $metric['delta'] > 0 ? '+' : '' }}{{ $metric['delta'] }}% vs last month</span></div>
<div class="admin-track" role="progressbar" aria-label="{{ $metric['label'] }}" aria-valuenow="{{ $metric['value'] }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ max(0,min(100,$metric['value'])) }}%;background-color:{{ $metric['color'] }}"></span></div>
</article>
@endforeach
</div>
</div>
@endsection
