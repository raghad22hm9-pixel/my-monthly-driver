<section class="active-subscriptions-dashboard" data-active-overview>
<header class="active-overview-heading"><div><h1><span data-ar="الاشتراكات النشطة" data-en="Active Subscriptions">الاشتراكات النشطة</span><span class="active-count">{{ $activeOverview['count'] }}</span></h1><p data-ar="اشتراكاتك الشهرية الحالية والطالبات المسجلات." data-en="Your current monthly subscriptions and registered students.">اشتراكاتك الشهرية الحالية والطالبات المسجلات.</p></div>
<label class="active-month-picker"><i data-lucide="calendar-days" aria-hidden="true"></i><span class="sr-only" data-ar="شهر الاشتراكات" data-en="Subscription month">شهر الاشتراكات</span><select data-active-month data-base-url="{{ route('driver.page','active') }}">
@foreach($activeOverview['months'] as $value=>$date)<option value="{{ $value }}" @selected($value===$activeOverview['month']) data-ar="{{ $date->locale('ar')->translatedFormat('F Y') }}" data-en="{{ $date->locale('en')->translatedFormat('F Y') }}">{{ $date->locale('ar')->translatedFormat('F Y') }}</option>@endforeach
</select></label></header>
<div class="active-stat-grid">
@foreach([
 ['users',$activeOverview['count'],'اشتراكات نشطة','Active Subscriptions','الطالبات المشتركات حاليًا','Students currently enrolled','teal'],
 ['wallet',number_format($activeOverview['monthly_value'],0),'القيمة الشهرية','Monthly Revenue','قيمة الاشتراكات وليست المبالغ المحصلة','From active subscriptions','teal'],
 ['clock-3',$activeOverview['pending'],'دفعات معلقة','Pending Payments','اشتراكات لم تسدد بعد','Awaiting payment this month','amber'],
 ['calendar-days',$activeOverview['service_days'],'أيام الخدمة','Service Days','أيام الخدمة خلال الشهر','Scheduled days across all subscriptions','blue']
 ] as $index=>$stat)
<article class="active-stat {{ $stat[6] }}"><span class="active-stat-icon"><i data-lucide="{{ $stat[0] }}" aria-hidden="true"></i></span><div><strong>{{ $stat[1] }}@if($index===1)<small>SAR</small>@endif</strong><b data-ar="{{ $stat[2] }}" data-en="{{ $stat[3] }}">{{ $stat[2] }}</b><small data-ar="{{ $stat[4] }}" data-en="{{ $stat[5] }}">{{ $stat[4] }}</small></div></article>
@endforeach
</div>
@foreach($activeOverview['groups'] as $agreements)
@php($subscription=$agreements->first())
<div class="active-agreement-strip">
<div class="active-agreement-period"><i data-lucide="calendar-days" aria-hidden="true"></i><div><div class="active-period-heading"><strong data-ar="فترة الاشتراك الحالية" data-en="Current Subscription Period">فترة الاشتراك الحالية</strong>@if($agreements->pluck('status')->unique()->count()===1)@include('student.partials.status',['status'=>$subscription->status])@endif</div>@include('pricing.period-label',['periodStart'=>$subscription->start_date,'periodEnd'=>$subscription->end_date])<small>{{ $agreements->unique('student_id')->count() }} <span data-ar="مشتركات" data-en="students">مشتركات</span> · {{ $subscription->schedules->where('is_enabled',true)->count() }} <span data-ar="أيام أسبوعيًا" data-en="days per week">أيام أسبوعيًا</span></small></div></div>
<div><i data-lucide="clock" aria-hidden="true"></i><div><small data-ar="الجدول" data-en="Schedule">الجدول</small>@include('pricing.service-days')
@php($times=$subscription->schedules->where('is_enabled',true)->map(fn($slot)=>substr($slot->pickup_time,0,5).'|'.substr($slot->return_time,0,5))->unique())
@if($times->count()===1)@php([$departure,$return]=explode('|',$times->first()))<small><span data-ar="الذهاب" data-en="Departure">الذهاب</span> <bdi dir="ltr">{{ $departure }}</bdi> · <span data-ar="العودة" data-en="Return">العودة</span> <bdi dir="ltr">{{ $return }}</bdi></small>@else<small data-ar="تختلف المواعيد حسب اليوم" data-en="Times vary by day">تختلف المواعيد حسب اليوم</small>@endif
</div></div>
<div><i data-lucide="map-pin" aria-hidden="true"></i><div><small data-ar="المسار" data-en="Route">المسار</small><strong>{{ $subscription->pickup_location }}</strong><small>{{ $subscription->dropoff_location }}</small></div></div>
<div class="active-agreement-price"><i data-lucide="coins" aria-hidden="true"></i><div><small data-ar="السعر الشهري للطالبة" data-en="Monthly Price (per student)">السعر الشهري للطالبة</small><strong><bdi dir="ltr">{{ number_format($subscription->monthly_price,2) }} SAR</bdi></strong></div></div>
</div>
@endforeach
<article class="active-students-card">
<header><h2><span data-ar="الطالبات المشتركات" data-en="Subscribed Students">الطالبات المشتركات</span><span class="active-count">{{ $activeOverview['students'] }}</span></h2><label class="active-student-search"><i data-lucide="search" aria-hidden="true"></i><input type="search" data-active-student-search data-placeholder-ar="البحث باسم الطالبة أو رقم الاشتراك..." data-placeholder-en="Search by student name or ID..." placeholder="البحث باسم الطالبة أو رقم الاشتراك..."></label></header>
@if($activeOverview['subscriptions']->isNotEmpty())
<div class="subscriber-table-scroll"><table class="driver-subscriber-table active-students-table"><thead><tr>
@foreach([['الطالبة','Student'],['المسار','Route'],['الحالة','Status'],['الدفع','Payment'],['الإجراءات','Actions']] as $heading)<th data-ar="{{ $heading[0] }}" data-en="{{ $heading[1] }}">{{ $heading[0] }}</th>@endforeach
</tr></thead><tbody>
@foreach($activeOverview['subscriptions'] as $subscription)
<tr data-active-student-row data-student-query="{{ $subscription->student->user->name }} {{ $subscription->reference }} {{ $subscription->student->university_id }}"><td><div class="active-student-person"><span class="active-student-avatar" aria-hidden="true">{{ mb_substr($subscription->student->user->name,0,1) }}</span><div><strong>{{ $subscription->student->user->name }}</strong><small>{{ $subscription->reference }}</small></div></div></td>
<td><strong>{{ $subscription->pickup_location }}</strong><small>{{ $subscription->dropoff_location }}</small></td><td>@include('student.partials.status',['status'=>$subscription->status])</td><td>@include('student.partials.status',['status'=>$subscription->payment?->status])</td>
<td><div class="subscription-row-actions">@include('driver.partials.subscription-details')@include('driver.partials.subscriber-message',['subscriber'=>$subscription])</div></td></tr>
@endforeach
<tr data-active-search-empty hidden><td colspan="5" data-ar="لا توجد نتائج مطابقة." data-en="No matching students.">لا توجد نتائج مطابقة.</td></tr>
</tbody></table></div>
@else<div class="empty-state" data-ar="لا توجد اشتراكات نشطة في الشهر المحدد." data-en="No active subscriptions for this month.">لا توجد اشتراكات نشطة في الشهر المحدد.</div>@endif
</article>
</section>
