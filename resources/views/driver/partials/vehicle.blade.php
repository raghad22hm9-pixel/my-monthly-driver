@php
    $vehicleDocuments = [
        ['registration', 'vehicle_registration_path', 'استمارة المركبة', 'Vehicle Registration (Istimara)', 'ارفع نسخة واضحة من استمارة المركبة.', 'Upload a clear copy of your vehicle registration (Istimara).'],
        ['license', 'driving_license_path', 'رخصة القيادة', 'Driving License', 'ارفع نسخة واضحة من رخصة القيادة.', 'Upload a clear copy of your driving license.'],
    ];
    $uploadedDocuments = collect($vehicleDocuments)->filter(fn ($document) => $driver->{$document[1]} && \Illuminate\Support\Facades\Storage::disk('local')->exists($driver->{$document[1]}))->count();
    $photoExists = $driver->vehicle_photo_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($driver->vehicle_photo_path);
@endphp

<form class="driver-card vehicle-showcase" method="POST" action="{{ route('driver.vehicle.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="vehicle-showcase-top">
        <div class="vehicle-photo">
            @if($photoExists)
                <img src="{{ route('driver.vehicle.file', 'photo') }}" alt="{{ $driver->vehicle_model }}">
            @else
                <i data-lucide="car-front" aria-hidden="true"></i>
                <small data-ar="لا توجد صورة للمركبة" data-en="No vehicle photo">لا توجد صورة للمركبة</small>
            @endif
        </div>
        <div class="vehicle-showcase-main">
            <h1>{{ $driver->vehicle_model ?: '—' }} · {{ $driver->vehicle_year ?: '—' }}</h1>
            <div class="vehicle-plate"><strong>{{ $driver->plate_number ?: '—' }}</strong><button type="button" data-copy-plate="{{ $driver->plate_number }}" aria-label="Copy plate number"><i data-lucide="copy" aria-hidden="true"></i></button></div>
            <div class="vehicle-state-row">
                <div class="vehicle-state {{ $driver->is_available ? 'available' : 'unavailable' }}"><i data-lucide="wifi" aria-hidden="true"></i><span><strong data-ar="{{ $driver->is_available ? 'متاحة' : 'غير متاحة' }}" data-en="{{ $driver->is_available ? 'Available' : 'Unavailable' }}">{{ $driver->is_available ? 'متاحة' : 'غير متاحة' }}</strong><small data-ar="{{ $driver->is_available ? 'مركبتك يمكنها استقبال الحجوزات' : 'لا يمكن استقبال حجوزات جديدة الآن' }}" data-en="{{ $driver->is_available ? 'Your vehicle can accept bookings' : 'New bookings are currently unavailable' }}">{{ $driver->is_available ? 'مركبتك يمكنها استقبال الحجوزات' : 'لا يمكن استقبال حجوزات جديدة الآن' }}</small></span></div>
                <div class="vehicle-state {{ $uploadedDocuments === 2 ? 'complete' : 'incomplete' }}"><i data-lucide="{{ $uploadedDocuments === 2 ? 'circle-check' : 'circle-alert' }}" aria-hidden="true"></i><span><strong data-ar="{{ $uploadedDocuments === 2 ? 'المستندات مكتملة' : 'المستندات غير مكتملة' }}" data-en="{{ $uploadedDocuments === 2 ? 'Documents Complete' : 'Documents Incomplete' }}">{{ $uploadedDocuments === 2 ? 'المستندات مكتملة' : 'المستندات غير مكتملة' }}</strong><small data-ar="{{ $uploadedDocuments === 2 ? 'تم رفع المستندات المطلوبة' : 'ارفع المستندات المطلوبة' }}" data-en="{{ $uploadedDocuments === 2 ? 'Required documents uploaded' : 'Upload required documents' }}">{{ $uploadedDocuments === 2 ? 'تم رفع المستندات المطلوبة' : 'ارفع المستندات المطلوبة' }}</small></span></div>
                <button type="button" class="vehicle-edit-button" data-edit-toggle><i data-lucide="pencil" aria-hidden="true"></i><span data-ar="تعديل المركبة" data-en="Edit Vehicle">تعديل المركبة</span></button>
            </div>
        </div>
    </div>

    @if(!$driver->vehicle?->pricing_profile_id)<p class="ai-pricing-error" data-ar="لتفعيل تسعير الاشتراكات، اضغط تعديل المركبة وحدد فئتها ومحركها ومقاعد الركاب وفق الاستمارة. لا نحدد الوقود تلقائيًا." data-en="To enable subscription pricing, edit the vehicle and select its registered profile, engine and passenger seats. Fuel is not guessed automatically.">لتفعيل تسعير الاشتراكات، اضغط تعديل المركبة وحدد فئتها ومحركها ومقاعد الركاب وفق الاستمارة. لا نحدد الوقود تلقائيًا.</p>@endif
    <div class="vehicle-facts">
        <label class="vehicle-profile-fact"><i data-lucide="car-front" aria-hidden="true"></i><span><small data-ar="المركبة والمحرك" data-en="Vehicle and engine">المركبة والمحرك</small><select name="pricing_profile_id" data-vehicle-profile disabled data-edit-field required><option value="" data-ar="اختر المركبة والمحرك" data-en="Select vehicle and engine">اختر المركبة والمحرك</option>@foreach(app(\App\Services\SubscriptionPricing::class)->profiles() as $id=>$profile)<option value="{{ $id }}" data-passenger-seats="{{ $profile['passenger_seats'] }}" @selected(old('pricing_profile_id',$driver->vehicle?->pricing_profile_id)===$id) data-ar="{{ $profile['name_ar'] }}" data-en="{{ app(\App\Services\SubscriptionPricing::class)->profileName($id) }}">{{ $profile['name_ar'] }}</option>@endforeach</select></span></label>

        <label><i data-lucide="calendar-days" aria-hidden="true"></i><span><small data-ar="السنة" data-en="Year">السنة</small><input type="number" name="vehicle_year" value="{{ $driver->vehicle_year }}" min="2000" max="{{ date('Y') + 1 }}" disabled data-edit-field required></span></label>
        <label><i data-lucide="id-card" aria-hidden="true"></i><span><small data-ar="رقم اللوحة" data-en="Plate Number">رقم اللوحة</small><input name="plate_number" value="{{ $driver->plate_number }}" disabled data-edit-field required maxlength="30"></span></label>
        <label><i data-lucide="palette" aria-hidden="true"></i><span><small data-ar="اللون" data-en="Color">اللون</small><input name="vehicle_color" value="{{ $driver->vehicle_color }}" disabled data-edit-field required maxlength="50"></span></label>
        <label><i data-lucide="armchair" aria-hidden="true"></i><span><small data-ar="مقاعد الركاب دون السائق" data-en="Passenger seats (exclude driver)">المقاعد</small><input type="number" name="vehicle_seats" data-passenger-seat-input value="{{ $driver->vehicle_seats }}" min="1" max="20" disabled data-edit-field required></span></label>
    </div>
    <div class="vehicle-edit-extra" hidden data-vehicle-edit-extra><label for="vehicle-photo-upload" data-ar="صورة المركبة (اختياري)" data-en="Vehicle photo (optional)">صورة المركبة (اختياري)</label><input id="vehicle-photo-upload" type="file" name="vehicle_photo" accept="image/png,image/jpeg,image/webp"></div>
    @if($errors->hasAny(['vehicle_type','vehicle_model','vehicle_year','plate_number','vehicle_color','vehicle_seats','vehicle_photo']))<p class="vehicle-form-error">{{ $errors->first() }}</p>@endif
    <div class="driver-edit-actions"><button class="vehicle-save-button" hidden data-edit-save type="submit" data-ar="حفظ التغييرات" data-en="Save Changes">حفظ التغييرات</button><button class="driver-cancel-button" hidden data-edit-cancel type="button" data-ar="إلغاء" data-en="Cancel">إلغاء</button></div>
</form>

<section class="driver-card vehicle-documents">
    <header class="vehicle-documents-header"><i data-lucide="shield" aria-hidden="true"></i><span><h2 data-ar="مستندات المركبة" data-en="Vehicle Documents">مستندات المركبة</h2><p data-ar="ارفع مستندات مركبتك وأدرها. جميع المستندات مطلوبة للتحقق." data-en="Upload and manage your vehicle documents. All documents are required for verification.">ارفع مستندات مركبتك وأدرها. جميع المستندات مطلوبة للتحقق.</p></span><strong class="vehicle-doc-count {{ $uploadedDocuments === 2 ? 'complete' : '' }}" data-ar="تم رفع {{ $uploadedDocuments }} من 2" data-en="{{ $uploadedDocuments }} of 2 uploaded">تم رفع {{ $uploadedDocuments }} من 2</strong></header>
    @if($uploadedDocuments < 2)<div class="vehicle-doc-alert"><i data-lucide="circle-alert" aria-hidden="true"></i><span><strong data-ar="المستندات بحاجة إلى اهتمامك" data-en="Documents need attention">المستندات بحاجة إلى اهتمامك</strong><small data-ar="يرجى رفع المستندات المطلوبة أدناه لإكمال ملف المركبة وتجنب تعطل الخدمة." data-en="Please upload the required documents below to complete your vehicle profile and avoid service interruptions.">يرجى رفع المستندات المطلوبة أدناه لإكمال ملف المركبة وتجنب تعطل الخدمة.</small></span></div>@endif
    <div class="vehicle-document-list">
    @foreach($vehicleDocuments as $document)
        @php $uploaded = $driver->{$document[1]} && \Illuminate\Support\Facades\Storage::disk('local')->exists($driver->{$document[1]}); @endphp
        <div class="vehicle-document-row"><span class="vehicle-document-icon"><i data-lucide="file-text" aria-hidden="true"></i></span><div class="vehicle-document-copy"><div><strong data-ar="{{ $document[2] }}" data-en="{{ $document[3] }}">{{ $document[2] }}</strong><em data-ar="مطلوب" data-en="Required">مطلوب</em></div><p data-ar="{{ $document[4] }}" data-en="{{ $document[5] }}">{{ $document[4] }}</p><small data-ar="الصيغ المقبولة: PDF وJPG وPNG | الحجم الأقصى: 5 ميجابايت" data-en="Accepted formats: PDF, JPG, PNG  |  Max size: 5 MB">الصيغ المقبولة: PDF وJPG وPNG | الحجم الأقصى: 5 ميجابايت</small></div><div class="vehicle-document-actions"><span class="vehicle-document-status {{ $uploaded ? ($driver->verification_status === 'approved' ? 'verified' : 'pending') : 'missing' }}"><i data-lucide="{{ $uploaded ? ($driver->verification_status === 'approved' ? 'circle-check' : 'clock-3') : 'circle-alert' }}" aria-hidden="true"></i><span data-ar="{{ $uploaded ? ($driver->verification_status === 'approved' ? 'موثّق' : 'قيد المراجعة') : 'مفقود' }}" data-en="{{ $uploaded ? ($driver->verification_status === 'approved' ? 'Verified' : 'Under review') : 'Missing' }}">{{ $uploaded ? ($driver->verification_status === 'approved' ? 'موثّق' : 'قيد المراجعة') : 'مفقود' }}</span></span><form method="POST" action="{{ route('driver.vehicle.document.upload', $document[0]) }}" enctype="multipart/form-data" data-document-upload>@csrf<input id="vehicle-document-{{ $document[0] }}" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required hidden><label for="vehicle-document-{{ $document[0] }}"><i data-lucide="upload" aria-hidden="true"></i><span data-ar="{{ $uploaded ? 'استبدال المستند' : 'رفع المستند' }}" data-en="{{ $uploaded ? 'Replace Document' : 'Upload Document' }}">{{ $uploaded ? 'استبدال المستند' : 'رفع المستند' }}</span></label></form>@if($uploaded)<a href="{{ route('driver.vehicle.file', $document[0]) }}" target="_blank" rel="noopener" data-ar="عرض المستند" data-en="View document">عرض المستند</a>@endif</div></div>
    @endforeach
    </div>
    @error('document')<p class="vehicle-form-error">{{ $message }}</p>@enderror
</section>
