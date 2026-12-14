@extends('layouts.auth')
@section('title', $role === 'student' ? 'تسجيل طالب' : 'تسجيل سائق')
@section('auth-content')
@php
    $driverErrorStep = 0;
    if ($errors->hasAny(['service_area','availability','service_description'])) $driverErrorStep = 1;
    if ($errors->hasAny(['pricing_profile_id','vehicle_seats','vehicle_model','vehicle_year','plate_number','vehicle_color','vehicle_photo','vehicle_registration'])) $driverErrorStep = 2;
    if ($errors->hasAny(['driver_photo','id_document','driving_license'])) $driverErrorStep = 3;
@endphp
<div class="auth-heading compact"><h1 data-ar="{{ $role === 'student' ? 'تسجيل طالب' : 'تسجيل سائق' }}" data-en="{{ $role === 'student' ? 'Student Registration' : 'Driver Registration' }}">{{ $role === 'student' ? 'تسجيل طالب' : 'تسجيل سائق' }}</h1><p @if($role === 'driver') data-registration-subtitle @endif data-ar="{{ $role === 'student' ? 'أنشئ حساب الطالب الخاص بك' : 'المعلومات الشخصية' }}" data-en="{{ $role === 'student' ? 'Create your student account' : 'Personal Information' }}">{{ $role === 'student' ? 'أنشئ حساب الطالب الخاص بك' : 'المعلومات الشخصية' }}</p></div>
<div class="auth-card registration-card {{ $role === 'driver' ? 'driver-registration-card' : 'student-registration-card' }}">
<form method="POST" action="{{ route('register.store', $role) }}" enctype="multipart/form-data" class="form-stack" data-registration-form data-role="{{ $role }}" data-initial-step="{{ $driverErrorStep }}">@csrf
@if($role === 'driver')
<div class="step-indicator" data-step-indicator><span data-step-circle="0">1</span><i></i><span data-step-circle="1">2</span><i></i><span data-step-circle="2">3</span><i></i><span data-step-circle="3">4</span></div>
@endif

<section class="registration-step" data-step="0">
    @if($role === 'driver')<h2 data-ar="المعلومات الشخصية" data-en="Personal Information">المعلومات الشخصية</h2>@endif
    <div class="form-grid single-column-grid">
        <div class="field full"><label for="name" data-ar="الاسم الكامل" data-en="Full Name">الاسم الكامل</label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="email" data-ar="البريد الإلكتروني" data-en="Email Address">البريد الإلكتروني</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@example.com">@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="phone" data-ar="رقم الجوال" data-en="Phone Number">رقم الجوال</label><input id="phone" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="05XXXXXXXX">@error('phone')<span class="field-error">{{ $message }}</span>@enderror</div>

@if($role === 'student')
        <div class="field full"><label for="location" data-ar="الموقع / الحي" data-en="Location / District">الموقع / الحي</label><input id="location" name="location" value="{{ old('location') }}" required data-placeholder-ar="مثال: حي الفهد" data-placeholder-en="Example: Al Fahd District" placeholder="مثال: حي الفهد">@error('location')<span class="field-error">{{ $message }}</span>@enderror</div>
@endif
        <div class="field"><label for="password" data-ar="كلمة المرور" data-en="Password">كلمة المرور</label><div class="password-field"><input id="password" type="password" name="password" required autocomplete="new-password" placeholder="••••••••"><button type="button" data-password-toggle><svg viewBox="0 0 24 24"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg></button></div>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="password_confirmation" data-ar="تأكيد كلمة المرور" data-en="Confirm Password">تأكيد كلمة المرور</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••"></div>
    </div>
</section>

@if($role === 'driver')
<section class="registration-step" data-step="1" hidden>
    <h2 data-ar="معلومات الخدمة" data-en="Service Information">معلومات الخدمة</h2>
    <div class="form-grid single-column-grid">
        <div class="field full"><label for="service_area" data-ar="الموقع / الحي" data-en="Location / District">الموقع / الحي</label><select id="service_area" name="service_area" required>@include('driver.partials.district-options',['selectedDistrict'=>old('service_area')])</select>@error('service_area')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label for="availability" data-ar="فترة الخدمة" data-en="Service period">فترة الخدمة</label><select id="availability" name="availability" required><option value="morning_afternoon" @selected(old('availability') === 'morning_afternoon') data-ar="صباحًا ومساءً" data-en="Morning & Afternoon">صباحًا ومساءً</option><option value="morning" @selected(old('availability') === 'morning') data-ar="صباحًا فقط" data-en="Morning Only">صباحًا فقط</option><option value="afternoon" @selected(old('availability') === 'afternoon') data-ar="مساءً فقط" data-en="Afternoon Only">مساءً فقط</option></select>@error('availability')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field full"><label for="service_description" data-ar="وصف مختصر للخدمة" data-en="Short Service Description">وصف مختصر للخدمة</label><textarea id="service_description" name="service_description" rows="3" required>{{ old('service_description') }}</textarea>@error('service_description')<span class="field-error">{{ $message }}</span>@enderror</div>
    </div>
</section>

<section class="registration-step" data-step="2" hidden>
    <h2 data-ar="معلومات المركبة" data-en="Vehicle Information">معلومات المركبة</h2>
@include('auth.driver-vehicle-fields')
<div class="form-grid vehicle-document-row">
        <div class="field"><label data-ar="صورة المركبة" data-en="Vehicle Photo">صورة المركبة</label><label class="upload-field"><input type="file" name="vehicle_photo" accept="image/png,image/jpeg" required data-file-input><span class="upload-icon">⇧</span><strong data-ar="اضغط لرفع صورة المركبة" data-en="Click to upload vehicle photo">اضغط لرفع صورة المركبة</strong><small data-file-name data-ar="JPG أو PNG، بحد أقصى 2MB" data-en="JPG or PNG, maximum 2MB">JPG أو PNG، بحد أقصى 2MB</small></label>@error('vehicle_photo')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label data-ar="استمارة المركبة" data-en="Vehicle Registration">استمارة المركبة</label><label class="upload-field compact-upload"><input type="file" name="vehicle_registration" accept="image/png,image/jpeg,application/pdf" required data-file-input><span>⇧</span><strong data-ar="رفع استمارة المركبة الحالية" data-en="Upload the current vehicle registration">رفع استمارة المركبة الحالية</strong><small data-file-name></small></label>@error('vehicle_registration')<span class="field-error">{{ $message }}</span>@enderror</div>
</div>
</section>

<section class="registration-step" data-step="3" hidden>
    <h2 data-ar="وثائق التحقق" data-en="Verification Documents">وثائق التحقق</h2>
    <div class="document-sections">
    <div class="document-section">
        <div class="document-section-title"><span class="document-number">1</span><strong data-ar="وثائق السائق" data-en="Driver Documents">وثائق السائق</strong></div>
        <div class="document-upload-stack">
        <div class="field"><label data-ar="صورة السائق" data-en="Driver Photo">صورة السائق</label><label class="upload-field compact-upload"><input type="file" name="driver_photo" accept="image/png,image/jpeg" required data-file-input><span>⇧</span><strong data-ar="رفع صورة شخصية واضحة" data-en="Upload a clear personal photo">رفع صورة شخصية واضحة</strong><small data-file-name></small></label>@error('driver_photo')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="field"><label data-ar="وثيقة الهوية" data-en="ID Document">وثيقة الهوية</label><label class="upload-field compact-upload"><input type="file" name="id_document" accept="image/png,image/jpeg,application/pdf" required data-file-input><span>⇧</span><strong data-ar="رفع الهوية أو الإقامة" data-en="Upload national ID or iqama">رفع الهوية أو الإقامة</strong><small data-file-name></small></label>@error('id_document')<span class="field-error">{{ $message }}</span>@enderror</div>
        </div>
    </div>
    <div class="document-section vehicle-documents">
        <div class="document-section-title"><span class="document-number">2</span><strong data-ar="وثائق المركبة" data-en="Vehicle Documents">وثائق المركبة</strong></div>
        <div class="document-upload-stack">
        <div class="field"><label data-ar="رخصة القيادة أو خطاب التفويض" data-en="Driving License or Authorization">رخصة القيادة أو خطاب التفويض</label><p class="field-help" data-ar="ارفع رخصة القيادة. إذا لم تكن مالك المركبة، ارفع خطاب تفويض المالك بدلًا منها." data-en="Upload your driving license. If you are not the vehicle owner, upload the owner's authorization letter instead.">ارفع رخصة القيادة. إذا لم تكن مالك المركبة، ارفع خطاب تفويض المالك بدلًا منها.</p><label class="upload-field compact-upload"><input type="file" name="driving_license" accept="image/png,image/jpeg,application/pdf" required data-file-input><span>⇧</span><strong data-ar="رفع رخصة القيادة أو خطاب التفويض" data-en="Upload driving license or authorization letter">رفع رخصة القيادة أو خطاب التفويض</strong><small data-file-name></small></label>@error('driving_license')<span class="field-error">{{ $message }}</span>@enderror</div>
        </div>
    </div>
    </div>
</section>
@endif

<div class="registration-actions"><button class="btn btn-outline" type="button" data-step-back hidden data-ar="رجوع" data-en="Back">رجوع</button><button class="btn btn-primary" type="button" data-step-next {{ $role === 'student' ? 'hidden' : '' }} data-ar="متابعة" data-en="Continue">متابعة</button><button class="btn btn-primary" type="submit" data-step-submit {{ $role === 'driver' ? 'hidden' : '' }} data-ar="{{ $role === 'student' ? 'إنشاء حساب الطالب' : 'إرسال للتحقق' }}" data-en="{{ $role === 'student' ? 'Create Student Account' : 'Submit for Verification' }}">{{ $role === 'student' ? 'إنشاء حساب الطالب' : 'إرسال للتحقق' }}</button></div>
</form></div>
<a class="back-home" href="{{ route('register') }}"><span class="registration-back-arrow" aria-hidden="true">←</span> <span data-ar="العودة لاختيار نوع الحساب" data-en="Back to account type selection">العودة لاختيار نوع الحساب</span></a>
@endsection
