@php
    $dayCounter=app(\App\Services\DriverSchedule::class);
    $week=collect(range(0,6))->mapWithKeys(function($day)use($driver,$tripSubscribers,$dayCounter){
        $planned=$driver->availabilities->first(fn($slot)=>(int)$slot->day_of_week===$day && $slot->is_available && $slot->start_time && $slot->end_time);
        $bookings=$tripSubscribers->filter(fn($sub)=>$sub->schedules->contains(fn($slot)=>(int)$slot->day_of_week===$day && $slot->is_enabled) && $dayCounter->countDays($sub->start_date,$sub->end_date,[$day])>0)->values();
        return [$day=>['planned'=>$planned,'bookings'=>$bookings,'count'=>$bookings->unique('student_id')->count()]];
    });
    $operating=$driver->availabilities->filter(fn($slot)=>$slot->is_available && $slot->start_time && $slot->end_time);
    $departures=$operating->map(fn($slot)=>substr($slot->start_time,0,5))->unique();
    $returns=$operating->map(fn($slot)=>substr($slot->end_time,0,5))->unique();
    $firstOpen=$week->search(fn($day)=>$day['count']>0);
@endphp
<section class="weekly-overview" data-weekly-overview>
<header class="weekly-overview-heading"><div><span class="weekly-heading-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span><h1 data-ar="جدولي الأسبوعي" data-en="My weekly schedule">جدولي الأسبوعي</h1></div><p data-ar="تعرض هذه الصفحة الاشتراكات المقبولة ومواعيد الرحلات لكل يوم من أيام الأسبوع." data-en="Accepted subscriptions and trip times for each day of the week.">تعرض هذه الصفحة الاشتراكات المقبولة ومواعيد الرحلات لكل يوم من أيام الأسبوع.</p></header>
<div class="weekly-metrics">
<article><span class="weekly-metric-icon"><i data-lucide="users" aria-hidden="true"></i></span><div><small data-ar="إجمالي المشاركات الأسبوعية" data-en="Weekly enrollments">إجمالي المشاركات الأسبوعية</small><strong data-weekly-enrollments>{{ $week->sum('count') }}</strong><span data-ar="مشاركة يومية" data-en="daily enrollments">مشاركة يومية</span></div></article>
<article><span class="weekly-metric-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span><div><small data-ar="أيام الخدمة" data-en="Service days">أيام الخدمة</small><strong>{{ $week->filter(fn($day)=>$day['planned'] || $day['count']>0)->count() }}</strong><span data-ar="أيام في الأسبوع" data-en="days per week">أيام في الأسبوع</span></div></article>
@foreach([[$departures,'sun','وقت الذهاب','Departure time'],[$returns,'moon','وقت العودة','Return time']] as [$values,$icon,$ar,$en])
<article class="weekly-metric-{{ $icon }}"><span class="weekly-metric-icon"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span><div><small data-ar="{{ $ar }}" data-en="{{ $en }}">{{ $ar }}</small>
@if($values->count()===1)<strong><bdi dir="ltr">{{ $values->first() }}</bdi></strong><span data-ar="{{ (int)substr($values->first(),0,2)<12?'صباحًا':((int)substr($values->first(),0,2)<16?'ظهرًا':'مساءً') }}" data-en="{{ (int)substr($values->first(),0,2)<12?'Morning':((int)substr($values->first(),0,2)<18?'Afternoon':'Evening') }}">{{ (int)substr($values->first(),0,2)<12?'صباحًا':((int)substr($values->first(),0,2)<16?'ظهرًا':'مساءً') }}</span>
@elseif($values->isNotEmpty())<strong class="weekly-varied" data-ar="حسب اليوم" data-en="Varies by day">حسب اليوم</strong><span data-ar="راجع المواعيد أدناه" data-en="See daily times below">راجع المواعيد أدناه</span>@else<strong>—</strong><span data-ar="لم تحدد المواعيد" data-en="Times not set">لم تحدد المواعيد</span>@endif
</div></article>
@endforeach
</div>
<div class="weekly-days">
@foreach($week as $day=>$info)
@php($planned=$info['planned'])
@php($bookings=$info['bookings'])
<details class="weekly-day-card" data-schedule-day="{{ $day }}" @if($firstOpen!==false && $firstOpen===$day) open @endif>
<summary>
<div class="weekly-day-heading"><div><strong data-ar="{{ $daysAr[$day] }}" data-en="{{ $daysEn[$day] }}">{{ $daysAr[$day] }}</strong><span class="weekly-day-count"><i data-lucide="users" aria-hidden="true"></i>{{ $info['count'] }} <span data-ar="مشتركات" data-en="subscribers">مشتركات</span></span></div><div class="weekly-day-controls">@if($info['count'])<span class="weekly-toggle-label"><span class="weekly-show" data-ar="عرض المشتركات" data-en="View subscribers">عرض المشتركات</span><span class="weekly-hide" data-ar="إخفاء المشتركات" data-en="Hide subscribers">إخفاء المشتركات</span></span>@endif<span class="weekly-chevron"><i data-lucide="chevron-down" aria-hidden="true"></i></span></div></div>
@if($planned || $bookings->isNotEmpty())
<div class="weekly-day-meta">
<div><i data-lucide="clock" aria-hidden="true"></i><div><small data-ar="موعد الرحلة" data-en="Trip time">موعد الرحلة</small>@if($planned)<span class="weekly-time-pair"><span><em class="outbound-dot"></em><small data-ar="الذهاب" data-en="Departure">الذهاب</small> <bdi dir="ltr">{{ substr($planned->start_time,0,5) }}</bdi></span><span><em class="return-dot"></em><small data-ar="العودة" data-en="Return">العودة</small> <bdi dir="ltr">{{ substr($planned->end_time,0,5) }}</bdi></span></span>@else<span data-ar="المواعيد حسب الاشتراكات أدناه" data-en="See agreed subscription times below">المواعيد حسب الاشتراكات أدناه</span>@endif</div></div>
<div><i data-lucide="map-pin" aria-hidden="true"></i><div><small data-ar="المسار" data-en="Route">المسار</small><span>{{ $bookings->pluck('dropoff_location')->filter()->unique()->implode(' · ') ?: '—' }}</span></div></div>
<div><i data-lucide="car-front" aria-hidden="true"></i><div><small data-ar="نوع الرحلة" data-en="Trip type">نوع الرحلة</small><span data-ar="ذهاب وعودة" data-en="Round trip">ذهاب وعودة</span></div></div>
</div>
@endif
@if($bookings->isEmpty())<p class="weekly-empty-day"><i data-lucide="calendar-x" aria-hidden="true"></i><span data-ar="لا توجد اشتراكات مقبولة لهذا اليوم." data-en="No accepted subscriptions for this day.">لا توجد اشتراكات مقبولة لهذا اليوم.</span></p>@endif
</summary>
@if($bookings->isNotEmpty())
<div class="weekly-subscribers-panel"><h2><span data-ar="المشتركات في هذا اليوم" data-en="Subscribers on this day">المشتركات في هذا اليوم</span> ({{ $info['count'] }})</h2>
<div class="weekly-table-scroll"><table><thead><tr><th>#</th><th data-ar="اسم الطالبة" data-en="Student name">اسم الطالبة</th><th data-ar="الرقم الجامعي" data-en="University ID">الرقم الجامعي</th><th data-ar="الحالة" data-en="Status">الحالة</th></tr></thead><tbody>
@foreach($bookings as $sub)
@php($slot=$sub->schedules->firstWhere('day_of_week',$day))
<tr data-schedule-subscription="{{ $sub->id }}" @if($loop->index>=4) data-weekly-extra-row="{{ $day }}" hidden @endif><td>{{ $loop->iteration }}</td><td><div class="weekly-student"><span class="weekly-student-avatar"><i data-lucide="user-round" aria-hidden="true"></i></span><div><strong>{{ $sub->student->user->name }}</strong><small>{{ $sub->reference }}</small>
@if(!$planned || substr($slot->pickup_time,0,5)!==substr($planned->start_time,0,5) || substr($slot->return_time,0,5)!==substr($planned->end_time,0,5))<small><span data-ar="الذهاب" data-en="Departure">الذهاب</span> <bdi dir="ltr">{{ substr($slot->pickup_time,0,5) }}</bdi> · <span data-ar="العودة" data-en="Return">العودة</span> <bdi dir="ltr">{{ substr($slot->return_time,0,5) }}</bdi></small>@endif
</div><a class="weekly-student-message" href="{{ route('driver.page',['page'=>'messages','conversation'=>$sub->student->user_id]) }}"><i data-lucide="message-square" aria-hidden="true"></i><span class="sr-only" data-ar="مراسلة الطالبة" data-en="Message student">مراسلة الطالبة</span></a></div></td><td>{{ $sub->student->university_id ?: '—' }}</td><td>@include('student.partials.status',['status'=>$sub->status])</td></tr>
@endforeach
</tbody></table></div>
@if($bookings->count()>4)<button type="button" class="weekly-view-all" data-weekly-view-all="{{ $day }}" data-count="{{ $bookings->count() }}" aria-expanded="false"><span data-weekly-view-label data-ar="عرض جميع المشتركات ({{ $bookings->count() }})" data-en="View all subscribers ({{ $bookings->count() }})">عرض جميع المشتركات ({{ $bookings->count() }})</span><i data-lucide="chevron-left" aria-hidden="true"></i></button>@endif
</div>
@endif
</details>
@endforeach
</div>
</section>
