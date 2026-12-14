<option value="" data-ar="اختر الحي" data-en="Select district">اختر الحي</option>
@foreach(app(\App\Services\SubscriptionPricing::class)->driverDistrictOptions() as $name=>$labels)
<option value="{{ $name }}" @selected(($selectedDistrict??'')===$name) data-ar="{{ $labels['ar'] }}" data-en="{{ $labels['en'] }}">{{ $labels['ar'] }}</option>
@endforeach
