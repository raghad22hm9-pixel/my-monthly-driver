@extends('layouts.app')
@section('title', $driver->user->name)
@section('content')
<section class="driver-search-page public-driver-profile">
    <div class="container driver-search-container student-content driver-profile-page">
        <a class="page-back" href="{{ route('home') }}"><i data-lucide="arrow-right" data-back-icon aria-hidden="true"></i><span data-ar="العودة إلى الرئيسية" data-en="Back to home">العودة إلى الرئيسية</span></a>
        <article class="student-card driver-profile-header">
            <img src="{{ $driver->profile_photo_url }}" alt="{{ $driver->user->name }}">
            <div>
                <div class="driver-profile-name"><h1 data-ar="{{ $driver->user->name ?: $driver->user->name }}" data-en="{{ $driver->user->name }}">{{ $driver->user->name ?: $driver->user->name }}</h1><span class="verified-badge" data-ar="موثّق" data-en="Verified">موثّق</span></div>
                <p>★ {{ $driver->rating }} ({{ $driver->reviews_count }} <span data-ar="تقييم" data-en="reviews">تقييم</span>)</p>
                <small class="profile-status {{ $driver->is_available ? 'is-available' : 'is-unavailable' }}" data-ar="{{ $driver->is_available ? 'متاح' : 'غير متاح' }}" data-en="{{ $driver->is_available ? 'Available' : 'Unavailable' }}">{{ $driver->is_available ? 'متاح' : 'غير متاح' }}</small>
            </div>
            <div class="profile-trust"><i data-lucide="shield-check" aria-hidden="true"></i><span data-ar="تم التحقق من الملف" data-en="Profile verified">تم التحقق من الملف</span></div>
        </article>
        <div class="driver-profile-grid">
            <div>
                <article class="student-card profile-section"><h2><i data-lucide="user-round" aria-hidden="true"></i><span data-ar="عن السائق" data-en="About Driver">عن السائق</span></h2><p>{{ $driver->service_description }}</p></article>
                <article class="student-card profile-section">
                    <h2><i data-lucide="car" aria-hidden="true"></i><span data-ar="المركبة والخدمة" data-en="Vehicle & Service">المركبة والخدمة</span></h2>
                    <dl>
                        <div><dt data-ar="المركبة" data-en="Vehicle">المركبة</dt><dd data-ar="{{ $driver->vehicle_model ?: $driver->vehicle_model }} · {{ $driver->vehicle_year }}" data-en="{{ $driver->vehicle_model }} · {{ $driver->vehicle_year }}">{{ $driver->vehicle_model ?: $driver->vehicle_model }} · {{ $driver->vehicle_year }}</dd></div>
                        <div><dt data-ar="اللون" data-en="Color">اللون</dt><dd data-ar="{{ $driver->vehicle_color ?: $driver->vehicle_color }}" data-en="{{ $driver->vehicle_color }}">{{ $driver->vehicle_color ?: $driver->vehicle_color }}</dd></div>
                        <div><dt data-ar="منطقة الخدمة" data-en="Service Area">منطقة الخدمة</dt><dd data-ar="{{ $driver->service_area ?: $driver->service_area }}" data-en="{{ $driver->service_area }}">{{ $driver->service_area ?: $driver->service_area }}</dd></div>
                        <div><dt data-ar="فترة الخدمة" data-en="Service period">فترة الخدمة</dt><dd data-ar="{{ match($driver->availability) { 'morning' => 'صباحًا', 'afternoon' => 'مساءً', 'morning_afternoon' => 'صباحًا ومساءً', default => 'غير محدد' } }}" data-en="{{ match($driver->availability) { 'morning' => 'Morning', 'afternoon' => 'Afternoon', 'morning_afternoon' => 'Morning & Afternoon', default => 'Not specified' } }}">{{ match($driver->availability) { 'morning' => 'صباحًا', 'afternoon' => 'مساءً', 'morning_afternoon' => 'صباحًا ومساءً', default => 'غير محدد' } }}</dd></div>
                    </dl>
                </article>
                <article class="student-card reviews-card">
                    <h2><i data-lucide="message-square" aria-hidden="true"></i><span data-ar="مراجعات الطلاب" data-en="Student Reviews">مراجعات الطلاب</span></h2>
                    @forelse($driver->reviews as $review)
                        <div><strong data-ar="{{ $review->student->user->name ?: $review->student->user->name }}" data-en="{{ $review->student->user->name }}">{{ $review->student->user->name ?: $review->student->user->name }}</strong><span>★ {{ $review->rating }}/5</span><p>{{ $review->comment }}</p></div>
                    @empty
                        <p data-ar="لا توجد مراجعات بعد." data-en="No reviews yet.">لا توجد مراجعات بعد.</p>
                    @endforelse
                </article>
            </div>
            <aside><article class="student-card profile-price">
                <span class="profile-price-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span>
                <small data-ar="السعر الشهري" data-en="Monthly Price">السعر الشهري</small>
                @include('pricing.profile-price')
                <a class="btn btn-primary btn-block" href="{{ route('login') }}" data-ar="طلب اشتراك شهري" data-en="Request Monthly Subscription">طلب اشتراك شهري</a>
                <p class="profile-login-note"><i data-lucide="log-in" aria-hidden="true"></i><span data-ar="سجّل الدخول لمتابعة طلبك" data-en="Sign in to continue your request">سجّل الدخول لمتابعة طلبك</span></p>
            </article></aside>
        </div>
    </div>
</section>
@endsection
