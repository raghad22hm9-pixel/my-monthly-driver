@php
    $dayNames=[['الأحد','Sunday'],['الاثنين','Monday'],['الثلاثاء','Tuesday'],['الأربعاء','Wednesday'],['الخميس','Thursday'],['الجمعة','Friday'],['السبت','Saturday']];
    $savedDays=old('days',$form['days']??[]);
    $activeDays=collect($savedDays)->filter(fn($d)=>!empty($d['enabled']));
    $varied=$activeDays->map(fn($d)=>($d['pickup']??'').'|'.($d['return']??''))->unique()->count()>1;
    $mode=old('schedule_mode',$varied?'per_day':'shared');
    $firstDay=$activeDays->first()??['pickup'=>'07:00','return'=>'14:00'];
@endphp
<fieldset class="compact-service-schedule" data-compact-schedule>
<legend data-ar="أيام وأوقات الخدمة" data-en="Service days and times">أيام وأوقات الخدمة</legend>
<div class="service-day-chips">
@foreach($dayNames as $i=>$name)<label><input type="checkbox" name="days[{{ $i }}][enabled]" value="1" @checked(old('days')!==null ? !empty($savedDays[$i]['enabled']) : (array_key_exists('days',$form)?!empty($savedDays[$i]['enabled']):$i<5))><span data-ar="{{ $name[0] }}" data-en="{{ $name[1] }}">{{ $name[0] }}</span></label>@endforeach
</div>
<input type="hidden" name="schedule_mode" value="{{ $mode }}" data-schedule-mode>
<div class="shared-service-times" data-shared-times @if($mode==='per_day') hidden @endif>
<label><span data-ar="الذهاب لجميع الأيام" data-en="Departure for all days">الذهاب لجميع الأيام</span><input type="time" name="shared_pickup" value="{{ old('shared_pickup',$firstDay['pickup']??'07:00') }}" @if($mode==='shared') required @endif></label>
<label><span data-ar="العودة لجميع الأيام" data-en="Return for all days">العودة لجميع الأيام</span><input type="time" name="shared_return" value="{{ old('shared_return',$firstDay['return']??'14:00') }}" @if($mode==='shared') required @endif></label>
</div>
<button type="button" class="service-customize" data-customize-schedule aria-expanded="{{ $mode==='per_day'?'true':'false' }}" @if($mode==='per_day') hidden @endif><span data-ar="تخصيص أوقات كل يوم" data-en="Customize times by day">تخصيص أوقات كل يوم</span></button>
<div class="per-day-service-times" data-per-day-times @if($mode==='shared') hidden @endif>
@foreach($dayNames as $i=>$name)<div data-day-time-row="{{ $i }}"><span data-ar="{{ $name[0] }}" data-en="{{ $name[1] }}">{{ $name[0] }}</span><label><small data-ar="الذهاب" data-en="Departure">الذهاب</small><input type="time" name="days[{{ $i }}][pickup]" value="{{ $fieldValue('days.'.$i.'.pickup','07:00') }}"></label><label><small data-ar="العودة" data-en="Return">العودة</small><input type="time" name="days[{{ $i }}][return]" value="{{ $fieldValue('days.'.$i.'.return','14:00') }}"></label></div>@endforeach
<button type="button" class="service-customize" data-use-shared-times data-ar="استخدام وقت موحد لجميع الأيام" data-en="Use shared times for all days">استخدام وقت موحد لجميع الأيام</button>
</div>
<noscript><p data-ar="لتخصيص وقت مختلف لكل يوم، فعّل JavaScript. سيُستخدم الوقت الموحد حاليًا." data-en="Enable JavaScript to customize each day. Shared times are used otherwise.">لتخصيص وقت مختلف لكل يوم، فعّل JavaScript. سيُستخدم الوقت الموحد حاليًا.</p></noscript>
</fieldset>
