@extends('layouts.dashboard')
@section('title','Students')
@section('page-title','Students')
@section('sidebar-items') @include('admin.nav') @endsection
@section('content')
<div class="admin-wrap">
@include('admin.errors')
@include('admin.filters')
<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Student</th><th>Email</th><th>Phone</th><th>Location</th><th>Subscription</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($students as $student)
@php($latest=$student->latestSubscription)
<tr><td><span class="admin-name"><span class="admin-avatar"><i data-lucide="users"></i></span><span data-ar="{{ $student->user->name ?: $student->user->name }}" data-en="{{ $student->user->name }}">{{ $student->user->name }}</span></span></td><td>{{ $student->user->email }}</td><td>{{ $student->user->phone }}</td><td>{{ $student->user->location }}</td><td><span class="admin-badge {{ $latest?->status ?? 'missing' }}">{{ ucfirst($latest?->status ?? 'None') }}</span></td><td><span class="admin-badge {{ $student->user->status }}">{{ ucfirst($student->user->status) }}</span></td><td><button type="button" class="admin-button-outline" onclick="document.getElementById('student-{{ $student->id }}').showModal()">View</button></td></tr>
<dialog id="student-{{ $student->id }}" class="admin-dialog admin-student-dialog">
<div class="admin-dialog-head"><h2>Student Details</h2><button type="button" onclick="this.closest('dialog').close()" aria-label="Close"><i data-lucide="x"></i></button></div>
<div class="admin-student-body">
<div class="admin-student-profile"><span class="admin-avatar"><i data-lucide="users"></i></span><div><strong data-ar="{{ $student->user->name ?: $student->user->name }}" data-en="{{ $student->user->name }}">{{ $student->user->name }}</strong><span class="admin-badge {{ $student->user->status }}"><i data-lucide="circle-check"></i>{{ ucfirst($student->user->status) }}</span></div></div>
<div class="admin-student-info"><i data-lucide="mail"></i><div><small>Email</small><strong>{{ $student->user->email }}</strong></div></div>
<div class="admin-student-info"><i data-lucide="phone"></i><div><small>Phone</small><strong>{{ $student->user->phone }}</strong></div></div>
<div class="admin-student-info"><i data-lucide="map-pin"></i><div><small>Location</small><strong>{{ $student->user->location }}</strong></div></div>
<div class="admin-student-info"><i data-lucide="file-text"></i><div><small>Subscription</small><strong>{{ ucfirst($latest?->status ?? 'None') }}</strong></div></div>
</div>
<div class="admin-dialog-foot"><button type="button" class="admin-button" onclick="this.closest('dialog').close()">Close</button></div>
</dialog>
@empty<tr><td colspan="7">No students found.</td></tr>@endforelse
</tbody></table></div>
@include('admin.pagination',['records'=>$students])
</div>
@endsection
