@extends('layouts.app')
@section('title', 'سائقي الشهري')
@section('content')
@php($featuredDriver = $drivers->first())
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <div class="hero-label"><span class="line-icon">◆</span><span data-ar="لطلاب جامعة نجران" data-en="For Najran University Students">لطلاب جامعة نجران</span></div>
            <h1 data-ar="نقل شهري موثوق لطلاب جامعة نجران." data-en="Reliable monthly transportation for Najran University students.">نقل شهري موثوق لطلاب جامعة نجران.</h1>
            <p data-ar="قارن بين السائقين، نظّم جدولك الجامعي، واختر سائقك الشهري بسهولة وثقة." data-en="Find trusted drivers, compare monthly options, organize your university schedule, and travel with confidence.">قارن بين السائقين، نظّم جدولك الجامعي، واختر سائقك الشهري بسهولة وثقة.</p>
            <div class="hero-actions"><a class="btn btn-primary btn-lg" href="{{ route('drivers.index') }}"><span data-ar="ابحث عن سائق" data-en="Find a Driver">ابحث عن سائق</span><span class="dir-arrow">←</span></a><a class="btn btn-outline btn-lg" href="{{ route('register', ['type' => 'driver']) }}" data-ar="انضم كسائق" data-en="Join as a Driver">انضم كسائق</a></div>
        </div>
        <div class="hero-media">
            <img src="{{ asset('images/monthly-driver-hero.jfif') }}" alt="طالب وسائق بجانب سيارة في الجامعة">
            <div class="media-card trip-card"><small data-ar="الرحلة القادمة" data-en="Next Trip">الرحلة القادمة</small><strong data-ar="الأحد · 7:00 ص" data-en="Sunday · 7:00 AM">الأحد · 7:00 ص</strong></div>
            <div class="media-card verified-card"><span data-ar="سائقون موثقون" data-en="Verified drivers">سائقون موثقون</span></div>
            <div class="media-card price-card"><a href="{{ route('drivers.index') }}" data-ar="احسب سعر اشتراكك" data-en="Calculate your subscription price">احسب سعر اشتراكك</a></div>
            <div class="schedule-chip"><small data-ar="الجدول" data-en="Schedule">الجدول</small><strong data-ar="الأحد – الخميس" data-en="Sun – Thu">الأحد – الخميس</strong></div>
        </div>
    </div>
</section>

<section class="section panel-section" id="how"><div class="container"><div class="section-heading"><h2 data-ar="كيف تعمل المنصة؟" data-en="How It Works">كيف تعمل المنصة؟</h2><p data-ar="أربع خطوات بسيطة لتنظيم نقلك الجامعي الشهري." data-en="Four simple steps to your monthly university transportation.">أربع خطوات بسيطة لتنظيم نقلك الجامعي الشهري.</p></div><div class="steps four-steps">
<article class="step-card"><span>01</span><h3 data-ar="ابحث عن سائق" data-en="Find a Driver">ابحث عن سائق</h3><p data-ar="تصفح السائقين الذين يخدمون منطقتك وقارن معلوماتهم وأسعارهم." data-en="Browse drivers serving your area and compare their profiles and pricing.">تصفح السائقين الذين يخدمون منطقتك وقارن معلوماتهم وأسعارهم.</p></article>
<article class="step-card"><span>02</span><h3 data-ar="قارن الخيارات" data-en="Compare Options">قارن الخيارات</h3><p data-ar="راجع التقييم والسعر الشهري والتوفر الأسبوعي قبل الاختيار." data-en="Review ratings, monthly prices, and weekly availability before choosing.">راجع التقييم والسعر الشهري والتوفر الأسبوعي قبل الاختيار.</p></article>
<article class="step-card"><span>03</span><h3 data-ar="أرسل طلب اشتراك" data-en="Request a Subscription">أرسل طلب اشتراك</h3><p data-ar="أدخل موقع الاستلام والجدول وطريقة الدفع ثم أرسل الطلب." data-en="Enter your pickup location, schedule, and payment method, then send the request.">أدخل موقع الاستلام والجدول وطريقة الدفع ثم أرسل الطلب.</p></article>
<article class="step-card"><span>04</span><h3 data-ar="اتبع جدولك" data-en="Follow Your Schedule">اتبع جدولك</h3><p data-ar="بعد قبول الطلب، اتبع جدول النقل المتفق عليه طوال الشهر." data-en="Once accepted, follow the agreed transportation schedule throughout the month.">بعد قبول الطلب، اتبع جدول النقل المتفق عليه طوال الشهر.</p></article>
</div></div></section>

<section class="section" id="about"><div class="container"><div class="section-heading"><h2 data-ar="لماذا سائقي الشهري؟" data-en="Why My Monthly Driver?">لماذا سائقي الشهري؟</h2></div><div class="feature-grid six-features">
@php($features = [
['▦','نقل شهري','Monthly Transportation','خطط لتنقلك الجامعي طوال الشهر بدل ترتيب كل رحلة منفردة.','Plan your university commute for the entire month, not trip by trip.'],
['✓','ملفات سائقين موثّقة','Verified Driver Profiles','تراجع المنصة مستندات السائق وتعرض حالة التحقق بوضوح.','The platform reviews driver documents and clearly shows verification status.'],
['✦','تسعير ذكي','AI Smart Pricing','احصل على سعر شهري مقترح حسب المسافة والجدول والطلب.','Get a monthly price recommendation based on distance, schedule, and vehicle.'],
['◷','جداول أسبوعية منظّمة','Organized Weekly Schedules','سجّل جدول الجامعة الأسبوعي مرة واحدة واتّبعه طوال الشهر.','Set your weekly university schedule once and follow it throughout the month.'],
['★','تقييمات ومراجعات','Ratings & Reviews','قارن السائقين باستخدام التقييمات والمراجعات المسجلة.','Compare drivers using recorded ratings and reviews.'],
['!','سائق بديل للطوارئ','Emergency Backup Driver','يدعم النظام البحث عن بديل عند تعذر السائق الأساسي.','The system supports finding a replacement when the assigned driver is unavailable.']
])
@foreach($features as $feature)<article class="feature-card"><span class="feature-icon">{{ $feature[0] }}</span><h3 data-ar="{{ $feature[1] }}" data-en="{{ $feature[2] }}">{{ $feature[1] }}</h3><p data-ar="{{ $feature[3] }}" data-en="{{ $feature[4] }}">{{ $feature[3] }}</p></article>@endforeach
</div></div></section>

<section class="section panel-section drivers-preview" id="drivers"><div class="container">
    <div class="drivers-section-head"><div><h2 data-ar="السائقون المتاحون" data-en="Available Drivers">السائقون المتاحون</h2><p data-ar="سائقون تم التحقق منهم ومستعدون لخدمة طلاب جامعة نجران." data-en="Verified drivers ready to serve Najran University students.">سائقون تم التحقق منهم ومستعدون لخدمة طلاب جامعة نجران.</p></div><a href="{{ route('drivers.index') }}"><span data-ar="عرض الكل" data-en="View all">عرض الكل</span> <span aria-hidden="true" data-ar="←" data-en="→">←</span></a></div>
    <div class="driver-preview-grid">@foreach($drivers as $driver)<article class="driver-preview-card">
        <div class="driver-preview-profile"><img loading="lazy" decoding="async" src="{{ $driver->profile_photo_url }}" alt=""><div><h3 data-ar="{{ $driver->user->name }}" data-en="{{ $driver->user->name }}">{{ $driver->user->name }}</h3><div class="driver-meta"><span>★ {{ $driver->rating }} ({{ $driver->reviews_count }})</span><span class="verified-badge">✓ <span data-ar="موثّق" data-en="Verified">موثّق</span></span></div></div></div>
        <ul class="driver-details"><li>◇ <span data-ar="{{ $driver->vehicle_model }} · {{ $driver->vehicle_year }}" data-en="{{ $driver->vehicle_model }} · {{ $driver->vehicle_year }}">{{ $driver->vehicle_model }} · {{ $driver->vehicle_year }}</span></li><li>⌖ <span data-ar="منطقة الخدمة: {{ $driver->service_area }}" data-en="Service Area: {{ $driver->service_area }}">منطقة الخدمة: {{ $driver->service_area }}</span></li><li>▦ <span data-ar="صباحًا ومساءً" data-en="Morning & Afternoon">صباحًا ومساءً</span></li></ul>
        <div class="driver-price"><a href="{{ route('drivers.index') }}" data-ar="عرض السعر حسب تفاصيل خدمتك" data-en="See pricing for your service">عرض السعر حسب تفاصيل خدمتك</a></div>
        <div class="driver-card-actions"><a class="btn btn-outline" href="{{ route('drivers.show', $driver->id) }}" data-ar="عرض الملف" data-en="View Profile">عرض الملف</a><a class="btn driver-request" href="{{ route('login') }}" data-ar="إرسال طلب" data-en="Request">إرسال طلب</a></div>
    </article>@endforeach</div>
</div></section>

<section class="section pricing-section"><div class="container pricing-grid"><div><h2 data-ar="سعر اشتراكك حسب خدمتك ومركبة السائق" data-en="Your subscription price depends on your service and the driver vehicle">سعر اشتراكك حسب خدمتك ومركبة السائق</h2><p data-ar="حدد الحي والوجهة والفترة وجدول الخدمة، ثم راجع السعر قبل إرسال الطلب. يلتزم السائق بالسعر عند القبول." data-en="Set your district, destination, dates and service schedule, then review the price before sending. The driver commits to that price on acceptance.">حدد الحي والوجهة والفترة وجدول الخدمة، ثم راجع السعر قبل إرسال الطلب. يلتزم السائق بالسعر عند القبول.</p><a class="btn btn-primary" href="{{ route('drivers.index') }}" data-ar="ابحث واحسب السعر" data-en="Find drivers and calculate price">ابحث واحسب السعر</a></div></div></section>

<section class="section panel-section"><div class="container"><div class="section-heading"><h2 data-ar="الأمان والموثوقية" data-en="Safety & Reliability">الأمان والموثوقية</h2></div><div class="safety-grid"><div>✓<span data-ar="تحقق داخل المنصة" data-en="Platform Verification">تحقق داخل المنصة</span></div><div>◇<span data-ar="معلومات المركبة" data-en="Vehicle Information">معلومات المركبة</span></div><div>★<span data-ar="تقييمات الطلاب" data-en="Student Ratings">تقييمات الطلاب</span></div><div>▦<span data-ar="تأكيد الجدول" data-en="Schedule Confirmation">تأكيد الجدول</span></div><div>↻<span data-ar="دعم السائق البديل" data-en="Backup Driver Support">دعم السائق البديل</span></div></div></div></section>

<section class="section faq-section"><div class="container faq-container"><div class="section-heading"><h2 data-ar="الأسئلة الشائعة" data-en="Frequently Asked Questions">الأسئلة الشائعة</h2></div>
@php($faqs = [
['كيف يعمل الاشتراك الشهري؟','How does the monthly subscription work?','تبحث عن سائق، ترسل طلبًا بجدولك وموقعك، وبعد القبول يبدأ النقل حسب الاتفاق طوال الشهر.','Find a driver, send a request with your schedule and location, and transportation begins after acceptance.'],
['كيف يحسب سعر الاشتراك؟','How is the monthly price calculated?','يحسب النموذج سعرًا تقديريًا بحسب الخدمة ومركبة السائق، ويُحفظ السعر داخل الاشتراك ويلتزم به السائق عند القبول.','The model estimates a price from your service and the driver vehicle. The subscription stores this price and the driver commits to it on acceptance.'],
['هل يمكنني مقارنة السائقين؟','Can I compare drivers?','نعم، ستتمكن من المقارنة حسب الموقع والسعر والتقييم والجدول المتاح.','Yes. You can compare drivers by location, price, rating, and availability.'],
['كيف يتم التحقق من السائق؟','How is a driver verified?','يرفع السائق الهوية ورخصة القيادة، ثم يراجعها مدير المنصة ويحدد حالة التحقق.','The driver uploads an ID and driving license for review by the platform administrator.'],
['ماذا يحدث عند تعذر السائق؟','What happens if the driver is unavailable?','يبلغ السائق عن عدم توفره، ويدعم النظام البحث عن سائق بديل وإشعار الطالب.','The driver reports unavailability, and the system supports finding a replacement and notifying the student.'],
['كيف يتم تسجيل الدفع؟','How is payment recorded?','يسجل النظام طريقة الدفع وحالته ومرجع الحوالة عند الحاجة، دون بوابة دفع إلكترونية.','The system records the payment method, status, and transfer reference when needed, without an online payment gateway.']
])
<div class="faq-list">@foreach($faqs as $i => $faq)<article class="faq-item"><button type="button" data-faq-toggle aria-expanded="false"><span data-ar="{{ $faq[0] }}" data-en="{{ $faq[1] }}">{{ $faq[0] }}</span><span class="faq-chevron">⌄</span></button><div class="faq-answer"><p data-ar="{{ $faq[2] }}" data-en="{{ $faq[3] }}">{{ $faq[2] }}</p></div></article>@endforeach</div>
</div></section>

<section class="public-cta"><div class="container"><h2 data-ar="هل أنت مستعد لتنظيم نقلك الجامعي؟" data-en="Ready to plan your university transportation?">هل أنت مستعد لتنظيم نقلك الجامعي؟</h2><p data-ar="أنشئ حسابك وابدأ إعداد خدمة النقل الشهرية." data-en="Create your account and start preparing your monthly transportation service.">أنشئ حسابك وابدأ إعداد خدمة النقل الشهرية.</p><div><a class="btn btn-white" href="{{ route('register', ['type' => 'student']) }}" data-ar="إنشاء حساب طالب" data-en="Create Student Account">إنشاء حساب طالب</a><a class="btn btn-dark-outline" href="{{ route('register', ['type' => 'driver']) }}" data-ar="انضم كسائق" data-en="Join as a Driver">انضم كسائق</a></div></div></section>
@endsection
@section('footer')<footer class="site-footer"><div class="container footer-grid"><div class="footer-brand"><a class="brand brand-on-dark" href="{{ route('home') }}"><span class="brand-mark"><svg viewBox="0 0 24 24"><path d="M5 17h14l-1-7a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2l-1 7Z"></path><path d="M3 17h18M7 17v2M17 17v2M8 13h.01M16 13h.01"></path></svg></span><span class="brand-copy"><strong>My Monthly Driver</strong><small>سائقي الشهري</small></span></a><p data-ar="نقل شهري موثوق لطلاب جامعة نجران." data-en="Reliable monthly transportation for Najran University students.">نقل شهري موثوق لطلاب جامعة نجران.</p></div><div><strong data-ar="المنصة" data-en="Platform">المنصة</strong><a href="#how" data-ar="كيف تعمل" data-en="How It Works">كيف تعمل</a><a href="{{ route('drivers.index') }}" data-ar="ابحث عن سائق" data-en="Find Drivers">ابحث عن سائق</a><a href="#about" data-ar="عن المنصة" data-en="About">عن المنصة</a></div><div><strong data-ar="الحساب" data-en="Account">الحساب</strong><a href="{{ route('login') }}" data-ar="تسجيل الدخول" data-en="Login">تسجيل الدخول</a><a href="{{ route('register') }}" data-ar="إنشاء حساب" data-en="Create Account">إنشاء حساب</a></div></div><div class="container footer-bottom"><span>© {{ date('Y') }} My Monthly Driver · Najran</span><button class="footer-language" type="button" data-language-toggle>◎ <span data-language-label>English</span></button></div></footer>@endsection
