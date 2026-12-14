@if($emergencyReports->isNotEmpty())
@php
$studentView=auth()->user()->role==='student';
$displayCases=$studentView?$emergencyReports:$emergencyReports->unique(fn($c)=>$c->batch_id?:'legacy-'.$c->id);
@endphp
<section class="emergency-cases" aria-label="Emergency coverage">
@unless($hideEmergencyHeading??false)<h2 data-ar="تغطية الرحلات الطارئة" data-en="Emergency trip coverage">تغطية الرحلات الطارئة</h2>@endunless
@foreach($displayCases as $item)
@php
$members=$studentView || !$item->batch_id ? collect([$item]) : $emergencyReports->where('batch_id',$item->batch_id)->sortBy('id')->values();
$case=$members->first();$trip=$case->trip_snapshot??[];$passengers=$trip['passenger_count']??$members->count();
$labels=['searching'=>['جارٍ البحث','Searching'],'offered'=>['بانتظار قبول البديل','Awaiting replacement acceptance'],'backup_found'=>['تغطية مؤكدة','Coverage confirmed'],'unavailable'=>['لا يوجد بديل مؤكد','No confirmed replacement'],'resolved'=>['بلاغ سابق مغلق','Closed legacy case']];
$labels['cancelled']=['بلاغ ملغى','Report cancelled'];
$label=$labels[$case->status]??[$case->status,$case->status];if (!$trip) $label=['بلاغ سابق محفوظ','Preserved historical case'];
$isBackup=auth()->user()->role==='driver' && $case->backup_driver_id===auth()->user()->driver?->id;
$recipientView=auth()->user()->role==='driver' && $case->driver_id!==auth()->user()->driver?->id;
$canViewStudents=!$studentView && !$recipientView;
$pendingInvitation=$recipientView && $case->hasPendingInvitation(auth()->user()->driver->id);
$reportExpanded=auth()->user()->role!=='admin' || ($loop->first && (!isset($reportPages) || $reportPages->currentPage()===1));
@endphp
<article class="emergency-case emergency-report-card" data-emergency-case="{{ $case->id }}">
@include('emergency.report-header')
<div class="report-card-body" id="emergency-body-{{ $case->id }}" @unless($reportExpanded) hidden @endunless>
@include('emergency.report-summary')
@if(auth()->user()->role==='driver' && $case->driver_id===auth()->user()->driver?->id && array_key_exists($case->batch_id?:'legacy-'.$case->id,$suitableDriverCounts??[]))
<div class="report-suitable-drivers"><span class="report-suitable-icon"><i data-lucide="users-round" aria-hidden="true"></i></span><strong data-suitable-driver-count>{{ $suitableDriverCounts[$case->batch_id?:'legacy-'.$case->id] }}</strong><span data-ar="السائقون المناسبون للتغطية" data-en="Drivers suitable for coverage">السائقون المناسبون للتغطية</span><small data-ar="وفق البيانات الحالية؛ العدد لا يعني موافقتهم. تتأكد التغطية عند قبول أحدهم." data-en="Based on current details; this does not mean they agreed. Coverage is confirmed when one accepts.">وفق البيانات الحالية؛ العدد لا يعني موافقتهم. تتأكد التغطية عند قبول أحدهم.</small></div>
@endif
<div class="report-notes"><section class="report-note"><span class="report-note-icon"><i data-lucide="file-text" aria-hidden="true"></i></span><div><h3 data-ar="سبب البلاغ" data-en="Report reason">Report reason</h3><p>{{ $case->reason ?: '—' }}</p></div></section>
<section class="report-note"><span class="report-note-icon"><i data-lucide="info" aria-hidden="true"></i></span><div class="report-note-content"><h3 data-ar="تفاصيل إضافية" data-en="Additional details">Additional details</h3>
@if($case->status==='offered')
<p class="emergency-hint"><span data-ar="طلب تغطية الرحلة متاح حتى موعد الذهاب" data-en="Trip coverage can be accepted until departure">طلب تغطية الرحلة متاح حتى موعد الذهاب</span> <bdi dir="ltr">{{ $case->offer_expires_at?->format('d/m/Y H:i') }}</bdi>. <span data-ar="يُغلق عند قبول سائق أو إلغاء صاحب البلاغ أو بدء الرحلة." data-en="It closes when a driver accepts, the owner cancels, or the trip starts.">يُغلق عند قبول سائق أو إلغاء صاحب البلاغ أو بدء الرحلة.</span></p>
@elseif($case->status==='backup_found' && $trip)
<p class="emergency-hint" data-ar="أكد البديل تغطية جميع المتأثرات لهذا اليوم فقط. الاشتراكات والأسعار الأصلية لم تتغير." data-en="The replacement confirmed all affected students for this date only. Original subscriptions and prices are unchanged.">أكد البديل تغطية جميع المتأثرات لهذا اليوم فقط. الاشتراكات والأسعار الأصلية لم تتغير.</p>
@if($isBackup && \Carbon\CarbonImmutable::parse($trip['date'].' '.$trip['departure'])->isFuture())<details class="emergency-settlement"><summary data-ar="تعذر عليّ تنفيذ التغطية" data-en="I can no longer cover this trip">تعذر عليّ تنفيذ التغطية</summary><p data-ar="الاعتذار يلغي تغطية الرحلة كاملة ويُشعر جميع المتأثرات ويبدأ البحث مجددًا." data-en="Withdrawing cancels the entire coverage, notifies all affected students and restarts search.">الاعتذار يلغي تغطية الرحلة كاملة ويُشعر جميع المتأثرات ويبدأ البحث مجددًا.</p><form method="POST" action="{{ route('driver.emergency.respond',$case) }}">@csrf<button class="btn btn-outline" name="decision" value="withdraw" data-ar="تأكيد الاعتذار وإعادة البحث" data-en="Confirm withdrawal and restart search">تأكيد الاعتذار وإعادة البحث</button></form></details>@endif
@elseif($case->status==='unavailable')
<p class="emergency-hint" data-ar="لم يتوفر سائق ملائم لتغطية الجميع. يلزم ترتيب وسيلة أخرى؛ لم تُوزّع المشتركات على سائقين مختلفين." data-en="No suitable driver can cover everyone. Arrange alternative transport; students were not split across different drivers.">لم يتوفر سائق ملائم لتغطية الجميع. يلزم ترتيب وسيلة أخرى؛ لم تُوزّع المشتركات على سائقين مختلفين.</p>
@elseif($case->status==='cancelled')<p class="emergency-hint" data-ar="ألغى السائق الأصلي البلاغ وأكد أنه سينفذ الرحلة بنفسه. لا توجد تغطية مطلوبة من البديل، والاشتراكات وأسعارها لم تتغير." data-en="The original driver cancelled this report and confirmed they will operate the trip. Replacement coverage is no longer required. Subscriptions and prices are unchanged.">ألغى السائق الأصلي البلاغ وأكد أنه سينفذ الرحلة بنفسه. لا توجد تغطية مطلوبة من البديل، والاشتراكات وأسعارها لم تتغير.</p>@endif
</div></section></div>
@if($pendingInvitation)@include('emergency.report-response')@endif
@if($recipientView && $case->canUndoDecline(auth()->user()->driver->id))
<section class="report-response-footer report-declined-footer">
<div><span class="report-response-icon"><i data-lucide="circle-x" aria-hidden="true"></i></span><p data-ar="سبق أن رفضت طلب التغطية." data-en="You declined this coverage request.">سبق أن رفضت طلب التغطية.</p></div>
<form method="POST" action="{{ route('driver.emergency.respond',$case) }}">@csrf
<button class="btn btn-outline" name="decision" value="undo_decline"><i data-lucide="undo-2" aria-hidden="true"></i><span data-ar="إلغاء الرفض" data-en="Undo decline">إلغاء الرفض</span></button>
</form></section>
@endif
@if(auth()->user()->role==='driver' && $case->driver_id===auth()->user()->driver?->id && $trip && in_array($case->status,['searching','offered','backup_found','unavailable'],true) && \Carbon\CarbonImmutable::parse($trip['date'].' '.$trip['departure'])->isFuture() && !$members->contains('credit_status','settled'))
@include('emergency.cancel-section')
@endif
@if(auth()->user()->role==='admin' && $trip && in_array($case->status,['searching','unavailable'],true) && \Carbon\CarbonImmutable::parse($trip['date'].' '.$trip['departure'])->isFuture() && !$members->contains('credit_status','settled'))<form method="POST" action="{{ route('admin.emergency.search',$case) }}" class="emergency-actions">@csrf<button class="btn btn-outline" data-ar="إعادة فحص السائقين" data-en="Check drivers again">إعادة فحص السائقين</button><span class="admin-retry-explanation" data-ar="يرسل دعوات للسائقين المناسبين؛ تتأكد التغطية بعد قبول أحدهم." data-en="Invites suitable drivers; coverage is confirmed only after one accepts.">يرسل دعوات للسائقين المناسبين؛ تتأكد التغطية بعد قبول أحدهم.</span></form>@endif
@if($studentView)@include('emergency.credit',['ledger'=>$case])
@elseif(auth()->user()->role==='admin' && $members->contains(fn($r)=>$r->credit_amount!==null))@include('emergency.admin-credits')@endif
</div></article>
@endforeach</section>@endif
