@extends('layouts.dashboard')
@php
$daysAr=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
$daysEn=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$titles=['emergency'=>['الطوارئ','Emergency'],'subscription'=>['اشتراكي','My Subscription'],'schedule'=>['جدولي','My Schedule'],'payments'=>['المدفوعات','Payments'],'messages'=>['الرسائل','Messages'],'notifications'=>['الإشعارات','Notifications'],'history'=>['سجل الاشتراكات','Booking History'],'reviews'=>['تقييم السائق','Rate Driver'],'profile'=>['ملفي الشخصي','My Profile']];
@endphp
@section('title',$titles[$page][0])
@section('page-title')<span data-ar="{{ $titles[$page][0] }}" data-en="{{ $titles[$page][1] }}">{{ $titles[$page][0] }}</span>@endsection
@section('content')<div class="student-content student-page-content student-{{ $page }}-page">
@if($page==='emergency')
@include('emergency.student')
@elseif($page==='subscription')
@include('student.partials.ride-card')
@if($activeSubscription) @include('pricing.stored-contract',['subscription'=>$activeSubscription]) @endif
@foreach($subscriptions->whereIn('status',['accepted','active'])->where('id','!=',$activeSubscription?->id) as $otherSubscription)
<article class="student-card pending-subscription-card" style="padding:20px"><strong data-ar="اشتراك مع {{ $otherSubscription->driver->user->name ?: $otherSubscription->driver->user->name }}" data-en="Subscription with {{ $otherSubscription->driver->user->name }}">اشتراك مع {{ $otherSubscription->driver->user->name ?: $otherSubscription->driver->user->name }}</strong><p>{{ $otherSubscription->reference }} · {{ $otherSubscription->start_date->format('Y-m-d') }} – {{ $otherSubscription->end_date->format('Y-m-d') }}</p>@include('student.partials.status',['status'=>$otherSubscription->status])<p><a href="{{ route('student.page',['page'=>'subscription','subscription_id'=>$otherSubscription->id]) }}" data-ar="عرض هذا الاشتراك" data-en="View this subscription">عرض هذا الاشتراك</a></p></article>
@endforeach
@foreach($subscriptions->where('status','pending') as $pendingSubscription)
<article class="student-card pending-subscription-card" style="padding:20px"><strong data-ar="طلب قيد المراجعة مع {{ $pendingSubscription->driver->user->name ?: $pendingSubscription->driver->user->name }}" data-en="Request pending with {{ $pendingSubscription->driver->user->name }}">طلب قيد المراجعة مع {{ $pendingSubscription->driver->user->name ?: $pendingSubscription->driver->user->name }}</strong><p>{{ $pendingSubscription->reference }} · {{ $pendingSubscription->start_date->format('Y-m-d') }} – {{ $pendingSubscription->end_date->format('Y-m-d') }}</p>@include('student.partials.status',['status'=>'pending']) @include('pricing.stored-contract',['subscription'=>$pendingSubscription])</article>
@endforeach
@if($activeSubscription)
<div class="subscription-actions">
<a href="{{ route('student.page',['page'=>'schedule','subscription_id'=>$activeSubscription->id]) }}"><span><i data-lucide="calendar"></i></span><b data-ar="عرض الجدول" data-en="View Schedule">عرض الجدول</b></a>
<a href="{{ route('student.page',['page'=>'payments','subscription_id'=>$activeSubscription->id]) }}"><span><i data-lucide="credit-card"></i></span><b data-ar="المدفوعات" data-en="Payments">المدفوعات</b></a>
<a href="{{ route('student.page','messages') }}"><span><i data-lucide="message-square"></i></span><b data-ar="راسل السائق" data-en="Message Driver">راسل السائق</b></a>
<a class="emergency-action" href="tel:{{ $activeSubscription->driver->user->phone }}"><span><i data-lucide="bell"></i></span><b data-ar="تواصل طارئ" data-en="Emergency Contact">تواصل طارئ</b></a>
</div>
<article class="student-card upcoming-trips"><h2 data-ar="الرحلات المجدولة القادمة" data-en="Upcoming Scheduled Trips">الرحلات المجدولة القادمة</h2>
@foreach($activeSubscription->schedules as $schedule)
<div class="upcoming-trip {{ $nextTrip && $nextTrip['schedule']->id === $schedule->id ? 'next' : '' }}"><strong data-ar="{{ $daysAr[$schedule->day_of_week] }}" data-en="{{ $daysEn[$schedule->day_of_week] }}">{{ $daysAr[$schedule->day_of_week] }}</strong><i data-lucide="clock"></i><span>{{ \Carbon\Carbon::parse($schedule->pickup_time)->format('g:i A') }}</span><i class="flow-arrow" data-lucide="arrow-right"></i><span>{{ $activeSubscription->dropoff_location }}</span><small data-ar="{{ $nextTrip && $nextTrip['schedule']->id === $schedule->id ? 'التالية' : 'مجدولة' }}" data-en="{{ $nextTrip && $nextTrip['schedule']->id === $schedule->id ? 'Next' : 'Scheduled' }}">{{ $nextTrip && $nextTrip['schedule']->id === $schedule->id ? 'التالية' : 'مجدولة' }}</small></div>
@endforeach
</article>
@endif
@elseif($page==='schedule')
<div class="page-heading split"><h1 data-ar="{{ $activeSubscription?->start_date->copy()->locale('ar')->translatedFormat('F Y') ?? now()->locale('ar')->translatedFormat('F Y') }}" data-en="{{ $activeSubscription?->start_date->format('F Y') ?? now()->format('F Y') }}">{{ $activeSubscription?->start_date->copy()->locale('ar')->translatedFormat('F Y') ?? now()->locale('ar')->translatedFormat('F Y') }}</h1><div class="view-switch"><button type="button" class="active" data-schedule-view="week" data-ar="أسبوعي" data-en="Weekly">أسبوعي</button><button type="button" data-schedule-view="list" data-ar="قائمة" data-en="List">قائمة</button></div></div>
<div class="make-schedule" data-schedule-panel="week">
@forelse($activeSubscription?->schedules ?? [] as $schedule)
<article><h2 data-ar="{{ $daysAr[$schedule->day_of_week] }}" data-en="{{ substr($daysEn[$schedule->day_of_week],0,3) }}">{{ $daysAr[$schedule->day_of_week] }}</h2><div class="schedule-day-trips">
<div class="outbound"><strong>🌅 {{ \Carbon\Carbon::parse($schedule->pickup_time)->format('H:i') }}</strong><small data-ar="← جامعة" data-en="→ Univ.">← جامعة</small></div>
<div class="inbound"><strong>↩ {{ \Carbon\Carbon::parse($schedule->return_time)->format('H:i') }}</strong><small data-ar="← منزل" data-en="→ Home">← منزل</small></div>
</div></article>
@empty<div class="empty-state" data-ar="لا يوجد جدول." data-en="No schedule.">لا يوجد جدول.</div>@endforelse
</div>
<div class="student-card schedule-list" data-schedule-panel="list" hidden>
@foreach($activeSubscription?->schedules ?? [] as $schedule)
<div><strong data-ar="{{ $daysAr[$schedule->day_of_week] }}" data-en="{{ $daysEn[$schedule->day_of_week] }}">{{ $daysAr[$schedule->day_of_week] }}</strong><section><p><i data-lucide="clock"></i> {{ \Carbon\Carbon::parse($schedule->pickup_time)->format('H:i') }} <i class="flow-arrow" data-lucide="arrow-right"></i> {{ $activeSubscription->dropoff_location }}</p><p><i data-lucide="clock"></i> {{ \Carbon\Carbon::parse($schedule->return_time)->format('H:i') }} <i class="flow-arrow" data-lucide="arrow-right"></i> {{ $activeSubscription->pickup_location }}</p></section><span data-ar="مجدولة" data-en="Scheduled">مجدولة</span></div>
@endforeach</div>
@elseif($page==='payments')
@include('student.partials.payments')
@elseif($page==='messages')
@include('student.partials.messages')
@elseif($page==='notifications')
@include('student.partials.notifications')
@elseif($page==='history')
@include('student.partials.history')
@elseif($page==='reviews')
@include('student.partials.review')
@elseif($page==='profile')
<form class="student-card profile-card" method="POST" action="{{ route('student.profile.update') }}">@csrf @method('PUT')<div class="profile-avatar"><span><i data-lucide="user"></i></span><strong>{{ auth()->user()->name }}</strong><small data-ar="طالب" data-en="Student">طالب</small></div><div class="profile-fields"><label><span data-ar="الاسم الكامل" data-en="Full Name">الاسم الكامل</span><input name="name" value="{{ old('name',auth()->user()->name) }}" required></label><label><span data-ar="البريد الإلكتروني" data-en="Email">البريد الإلكتروني</span><input type="email" name="email" value="{{ old('email',auth()->user()->email) }}" required></label><label><span data-ar="الهاتف" data-en="Phone">الهاتف</span><input name="phone" value="{{ old('phone',auth()->user()->phone) }}" required></label><label><span data-ar="الموقع" data-en="Location">الموقع</span><input name="location" value="{{ old('location',auth()->user()->location) }}" required></label><button class="btn btn-primary btn-block" data-ar="حفظ التغييرات" data-en="Save Changes">حفظ التغييرات</button></div></form>
@endif</div>@endsection
