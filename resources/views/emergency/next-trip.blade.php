@php($coverage=$nextTrip['emergency']??null)
@if($coverage)
<div class="emergency-hint" role="status">
<strong data-ar="تنبيه الرحلة القادمة" data-en="Next trip notice">تنبيه الرحلة القادمة</strong> · <bdi dir="ltr">{{ $coverage->unavailable_date->format('d/m/Y') }}</bdi>
@if($coverage->status==='backup_found' && $coverage->backupDriver)
<p><span data-ar="سيقوم البديل المؤكد بنقل الطالبة:" data-en="Confirmed replacement for this trip:">سيقوم البديل المؤكد بنقل الطالبة:</span> {{ $coverage->backupDriver->user->name }}</p>
@else
<p data-ar="السائق الأصلي متعذر، ولا يوجد بديل مؤكد لهذه الرحلة بعد. راجعي صفحة الطوارئ ورتبي وسيلة بديلة عند الحاجة." data-en="The original driver is unavailable and no replacement is confirmed yet. Check Emergency and arrange alternative transport if needed.">السائق الأصلي متعذر، ولا يوجد بديل مؤكد لهذه الرحلة بعد. راجعي صفحة الطوارئ ورتبي وسيلة بديلة عند الحاجة.</p>
@endif
<a href="{{ route('student.page','emergency') }}" data-ar="عرض تفاصيل التغطية" data-en="View coverage details">عرض تفاصيل التغطية</a>
</div>
@endif
