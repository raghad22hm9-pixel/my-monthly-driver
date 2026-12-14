<div class="subscription-agreement-summary">
<div><small data-ar="الفترة" data-en="Period">الفترة</small>@include('pricing.period-label',['periodStart'=>$subscription->start_date,'periodEnd'=>$subscription->end_date])</div>
<div><small data-ar="الجدول" data-en="Schedule">الجدول</small>
@include('pricing.service-days')
@php($times=$subscription->schedules->where('is_enabled',true)->groupBy(fn($slot)=>substr($slot->pickup_time,0,5).'|'.substr($slot->return_time,0,5)))
@if($times->count()===1)
@php([$departure,$return]=explode('|',$times->keys()->first()))
<span class="agreement-times"><span data-ar="الذهاب" data-en="Departure">الذهاب</span> <bdi dir="ltr">{{ $departure }}</bdi> · <span data-ar="العودة" data-en="Return">العودة</span> <bdi dir="ltr">{{ $return }}</bdi></span>
@elseif($times->isNotEmpty())<span data-ar="مواعيد مختلفة حسب اليوم — عرض التفاصيل" data-en="Times vary by day — view details">مواعيد مختلفة حسب اليوم — عرض التفاصيل</span>@endif
</div>
<div><small data-ar="السعر الشهري" data-en="Monthly price">السعر الشهري</small><strong><bdi dir="ltr">{{ number_format($subscription->monthly_price,2) }} SAR</bdi></strong></div>
</div>
