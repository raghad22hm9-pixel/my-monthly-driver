<div class="driver-vehicle-fields">
    <div class="driver-vehicle-primary-row">
        <div class="field"><label for="pricing_profile_id" data-ar="فئة المركبة والمحرك حسب الاستمارة" data-en="Registered vehicle and engine profile">فئة المركبة والمحرك حسب الاستمارة</label>
        <select id="pricing_profile_id" name="pricing_profile_id" data-vehicle-profile required><option value="" data-ar="اختر الفئة والمحرك" data-en="Select vehicle and engine">اختر الفئة والمحرك</option>
        @foreach(app(\App\Services\SubscriptionPricing::class)->profiles() as $id=>$profile)<option value="{{ $id }}" data-passenger-seats="{{ $profile['passenger_seats'] }}" @selected(old('pricing_profile_id')===$id) data-ar="{{ $profile['name_ar'] }}" data-en="{{ app(\App\Services\SubscriptionPricing::class)->profileName($id) }}">{{ $profile['name_ar'] }}</option>@endforeach</select>
        @error('pricing_profile_id')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="vehicle_seats" data-ar="مقاعد الركاب دون السائق" data-en="Passenger seats excluding driver">مقاعد الركاب دون السائق</label><input id="vehicle_seats" type="number" name="vehicle_seats" value="{{ old('vehicle_seats') }}" min="1" max="19" data-passenger-seat-input required>@error('vehicle_seats')<span class="field-error">{{ $message }}</span>@enderror</div>
    </div>
    <div class="driver-vehicle-secondary-row">
        <div class="driver-vehicle-paired-fields">
        <div class="field"><label for="vehicle_year" data-ar="سنة الموديل" data-en="Model year">سنة الموديل</label><input id="vehicle_year" type="number" name="vehicle_year" value="{{ old('vehicle_year') }}" min="2000" max="{{ date('Y')+1 }}" required>@error('vehicle_year')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="plate_number" data-ar="رقم اللوحة" data-en="Plate number">رقم اللوحة</label><input id="plate_number" name="plate_number" value="{{ old('plate_number') }}" maxlength="30" required>@error('plate_number')<span class="field-error">{{ $message }}</span>@enderror</div>
        </div>
        <div class="field"><label for="vehicle_color" data-ar="اللون" data-en="Color">اللون</label><input id="vehicle_color" name="vehicle_color" value="{{ old('vehicle_color') }}" maxlength="50" required>@error('vehicle_color')<span class="field-error">{{ $message }}</span>@enderror</div>
    </div>
</div>
