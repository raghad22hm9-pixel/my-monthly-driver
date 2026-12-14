@php
    $pricing=app(\App\Services\SubscriptionPricing::class);
    $form=$form??session('pricing.search',[]);
    $fieldValue=fn($key,$default='')=>old($key,data_get($form,$key,$default));
@endphp
<div class="ai-service-fields">
    <div class="profile-fields">
        <label><span data-ar="حي الالتقاط" data-en="Pickup district">حي الالتقاط</span>
            <select name="district_id" required><option value="" data-ar="اختر الحي" data-en="Select district">اختر الحي</option>
            @foreach($pricing->districts() as $id=>$names)<option value="{{ $id }}" @selected($fieldValue('district_id')===$id) data-ar="{{ $names['ar'] }}" data-en="{{ $names['en'] }}">{{ $names['ar'] }}</option>@endforeach</select>
        </label>
        <label><span data-ar="الوجهة" data-en="Destination">الوجهة</span><select name="destination_id" required>
            @foreach($pricing->destinations() as $id=>$names)<option value="{{ $id }}" @selected($fieldValue('destination_id','NU_MAIN_WEST_GATE')===$id) data-ar="{{ $names[0] }}" data-en="{{ $names[1] }}">{{ $names[0] }}</option>@endforeach
        </select></label>
        <label><span data-ar="بداية الاشتراك" data-en="Subscription start">بداية الاشتراك</span><input type="date" name="start_date" value="{{ $fieldValue('start_date',now()->toDateString()) }}" min="{{ now()->toDateString() }}" max="2030-12-31" required></label>
        <label><span data-ar="نهاية الاشتراك" data-en="Subscription end">نهاية الاشتراك</span><input type="date" name="end_date" value="{{ $fieldValue('end_date',now()->endOfMonth()->toDateString()) }}" min="{{ now()->toDateString() }}" max="2030-12-31" required></label>
        <label><span data-ar="طريقة الالتقاط" data-en="Pickup arrangement">طريقة الالتقاط</span><select name="pickup_arrangement" required><option value="home" @selected($fieldValue('pickup_arrangement','home')==='home') data-ar="من المنزل" data-en="Home pickup">من المنزل</option><option value="meeting_point" @selected($fieldValue('pickup_arrangement')==='meeting_point') data-ar="نقطة تجمع" data-en="Meeting point">نقطة تجمع</option></select></label>
        <label><span data-ar="مسافة الذهاب إن كنت تعرفها (كم، اختياري)" data-en="Known one-way distance (km, optional)">مسافة الذهاب إن كنت تعرفها (كم، اختياري)</span><input type="number" name="distance_km" min="0.1" max="200" step="0.1" value="{{ $fieldValue('distance_km') }}"></label>
    </div>
    @if($compact??false)
    @include('pricing.compact-schedule')
    @else
    <fieldset class="ai-schedule"><legend data-ar="جدول الخدمة الأسبوعي" data-en="Weekly service schedule">جدول الخدمة الأسبوعي</legend>
    @foreach([['الأحد','Sunday'],['الاثنين','Monday'],['الثلاثاء','Tuesday'],['الأربعاء','Wednesday'],['الخميس','Thursday'],['الجمعة','Friday'],['السبت','Saturday']] as $i=>$names)
    <div class="ai-day"><label><input type="checkbox" name="days[{{ $i }}][enabled]" value="1" @checked(old('days')!==null ? (bool)old("days.$i.enabled",false) : (array_key_exists('days',$form) ? !empty($form['days'][$i]['enabled']) : $i<5))><span data-ar="{{ $names[0] }}" data-en="{{ $names[1] }}">{{ $names[0] }}</span></label>
        <label><small data-ar="الذهاب" data-en="Departure">الذهاب</small><input type="time" name="days[{{ $i }}][pickup]" value="{{ $fieldValue('days.'.$i.'.pickup','07:00') }}" aria-label="Departure"></label>
        <label><small data-ar="العودة" data-en="Return">العودة</small><input type="time" name="days[{{ $i }}][return]" value="{{ $fieldValue('days.'.$i.'.return','14:00') }}" aria-label="Return"></label>
    </div>@endforeach
    </fieldset>
    @endif
</div>
