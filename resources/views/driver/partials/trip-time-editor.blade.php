@php
    $saved=$driver->availabilities->keyBy('day_of_week');
    $varied=$uniform->count()>1;
    $mode=old('schedule_mode',$varied?'per_day':'shared');
    $first=$operating->first();
@endphp
<form class="weekly-trip-form" method="POST" action="{{ route('driver.availability.update') }}" data-weekly-trip-form>
    @csrf @method('PUT')
    <fieldset class="weekly-trip-days"><legend data-ar="أيام الرحلة" data-en="Trip days">أيام الرحلة</legend>@foreach(range(0,6) as $i)<label><input type="checkbox" name="days[{{ $i }}][enabled]" value="1" @checked(old('days')!==null?old("days.$i.enabled",false):($saved->get($i)?->is_available??false)) data-weekly-day="{{ $i }}"><span data-ar="{{ $daysAr[$i] }}" data-en="{{ $daysEn[$i] }}">{{ $daysAr[$i] }}</span></label>@endforeach</fieldset>
    <div data-weekly-feedback role="alert" class="field-error">@if($errors->any())@include('pricing.message',['message'=>$errors->first()])@endif</div>
    <input type="hidden" name="schedule_mode" value="{{ $mode }}" data-weekly-mode>
    <div class="weekly-shared-times" data-weekly-shared @if($mode!=='shared') hidden @endif><label><span data-ar="موعد الذهاب" data-en="Departure time">موعد الذهاب</span><input type="time" name="shared_departure" value="{{ old('shared_departure',$first?substr($first->start_time,0,5):'') }}" @required($mode==='shared')></label><label><span data-ar="موعد العودة" data-en="Return time">موعد العودة</span><input type="time" name="shared_return" value="{{ old('shared_return',$first?substr($first->end_time,0,5):'') }}" @required($mode==='shared')></label></div>
    <button type="button" class="weekly-customize" data-weekly-customize @if($mode!=='shared') hidden @endif data-ar="تخصيص وقت كل يوم" data-en="Set times for each day">تخصيص وقت كل يوم</button>
    <div data-weekly-custom @if($mode!=='per_day') hidden @endif>@foreach(range(0,6) as $i)<div class="weekly-custom-row" data-weekly-row="{{ $i }}"><strong data-ar="{{ $daysAr[$i] }}" data-en="{{ $daysEn[$i] }}">{{ $daysAr[$i] }}</strong><label><span data-ar="الذهاب" data-en="Departure">الذهاب</span><input type="time" name="days[{{ $i }}][start]" value="{{ old("days.$i.start",$saved->get($i)?substr($saved->get($i)->start_time??'',0,5):'') }}">@error("days.$i.start")<small class="field-error">@include('pricing.message',['message'=>$message])</small>@enderror</label><label><span data-ar="العودة" data-en="Return">العودة</span><input type="time" name="days[{{ $i }}][end]" value="{{ old("days.$i.end",$saved->get($i)?substr($saved->get($i)->end_time??'',0,5):'') }}">@error("days.$i.end")<small class="field-error">@include('pricing.message',['message'=>$message])</small>@enderror</label></div>@endforeach<button type="button" class="weekly-customize" data-weekly-uniform data-ar="استخدام وقت موحد" data-en="Use shared times">استخدام وقت موحد</button></div>
    <div class="weekly-editor-actions"><button class="btn btn-primary" type="submit" data-ar="حفظ المواعيد" data-en="Save schedule">حفظ المواعيد</button><button class="btn btn-outline" type="button" data-weekly-cancel data-ar="إلغاء التعديل" data-en="Cancel editing">إلغاء التعديل</button></div>
</form>
