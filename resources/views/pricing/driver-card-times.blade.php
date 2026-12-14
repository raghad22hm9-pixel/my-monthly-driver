@php
    $dayAr=['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
    $dayEn=['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    $timeGroups=$driver['schedule']->sortBy('day_of_week')->groupBy(fn($slot)=>substr($slot->start_time,0,5).'|'.substr($slot->end_time,0,5));
@endphp
<p class="driver-search-times driver-times-summary">
<i data-lucide="clock" aria-hidden="true"></i><small data-ar="المواعيد:" data-en="Trip times:">المواعيد:</small> <span>
@foreach($timeGroups as $times=>$slots)
@php
    $days=$slots->pluck('day_of_week')->map(fn($day)=>(int)$day)->values()->all();
    $consecutive=count($days)>1 && max($days)-min($days)+1===count($days);
    $ar=$consecutive?$dayAr[$days[0]].'–'.$dayAr[end($days)]:implode('، ',array_map(fn($day)=>$dayAr[$day],$days));
    $en=$consecutive?$dayEn[$days[0]].'–'.$dayEn[end($days)]:implode(', ',array_map(fn($day)=>$dayEn[$day],$days));
    [$departure,$return]=explode('|',$times);
@endphp
@unless($loop->first)<span aria-hidden="true"> · </span>@endunless
<span data-ar="{{ $ar }}" data-en="{{ $en }}">{{ $ar }}</span> <span class="driver-trip-time"><bdi dir="ltr" data-driver-time-start>{{ $departure }}</bdi><span aria-hidden="true">–</span><bdi dir="ltr" data-driver-time-end>{{ $return }}</bdi></span>
@endforeach
</span></p>
