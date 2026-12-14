@php
$tab=in_array(request('tab'),['current','history','covers'],true)?request('tab'):'covers';
$isCurrent=fn($case)=>$case->unavailable_date->toDateString()>=today()->toDateString() && $case->trip_snapshot && !in_array($case->status,['resolved','cancelled'],true);
$ownCases=$emergencyReports->where('driver_id',$driver->id);
$currentCases=$ownCases->filter($isCurrent);
$coverageCases=$emergencyReports->filter(fn($c)=>$c->driver_id!==$driver->id && ($c->hasPendingInvitation($driver->id) || $c->hasDeclinedInvitation($driver->id)
    || (in_array($c->status,['backup_found','resolved'],true) && $c->backup_driver_id===$driver->id)));
$oldCases=$ownCases->reject($isCurrent);
$caseCount=fn($items)=>$items->unique(fn($c)=>$c->batch_id?:'legacy-'.$c->id)->count();
@endphp
<section class="emergency-workspace">
<header class="emergency-page-heading"><h1 data-ar="بلاغات الطوارئ" data-en="Emergency Reports">بلاغات الطوارئ</h1><p data-ar="إدارة مشكلات الرحلات والسائقين البدلاء وحالات الطوارئ." data-en="Manage trip issues, replacements and emergency cases.">إدارة مشكلات الرحلات والسائقين البدلاء وحالات الطوارئ.</p></header>
<details class="emergency-create" @if(old('unavailable_date')) open @endif><summary class="btn btn-primary"><i data-lucide="plus" aria-hidden="true"></i><span data-ar="إنشاء بلاغ جديد" data-en="Create new report">إنشاء بلاغ جديد</span></summary>@include('emergency.report-form')</details>
<nav class="emergency-tabs" aria-label="Emergency reports">
@foreach([['current','الحالات الحالية','Current cases',$caseCount($currentCases)],['history','السجل السابق','Previous reports',$caseCount($oldCases)],['covers','طلبات التغطية','Cover Requests',$caseCount($coverageCases)]] as [$key,$ar,$en,$count])
<a class="{{ $tab===$key?'active':'' }}" href="{{ route('driver.page',['page'=>'emergency','tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif><span data-ar="{{ $ar }}" data-en="{{ $en }}">{{ $ar }}</span><b>{{ $count }}</b></a>
@endforeach</nav>
@php($visibleCases=match($tab){'history'=>$oldCases,'covers'=>$coverageCases,default=>$currentCases})
@include('emergency.cases',['emergencyReports'=>$visibleCases,'hideEmergencyHeading'=>true])
@if($visibleCases->isEmpty())<div class="driver-card empty-state"><i data-lucide="shield-check" aria-hidden="true"></i><p data-ar="{{ match($tab){'history'=>'لا توجد بلاغات سابقة.','covers'=>'لا توجد طلبات تغطية أو رحلات بديلة مؤكدة.',default=>'لا توجد حالات طوارئ حالية.'} }}" data-en="{{ match($tab){'history'=>'No previous reports.','covers'=>'No coverage requests or confirmed replacement trips.',default=>'No current emergency cases.'} }}">لا توجد بلاغات في هذا التبويب.</p></div>@endif
</section>
