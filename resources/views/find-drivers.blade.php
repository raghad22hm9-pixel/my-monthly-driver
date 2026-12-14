@extends(request()->routeIs('student.drivers.index') ? 'layouts.dashboard' : 'layouts.app')
@section('title','Find Drivers')
@section('body-class','drivers-page compact-driver-search-page')
@section('page-title')<span data-ar="البحث عن سائق" data-en="Find Drivers">البحث عن سائق</span>@endsection
@section('content')
@php($pricing=app(\App\Services\SubscriptionPricing::class))
<section class="driver-search-page compact-driver-search" data-driver-search>
<div class="container driver-search-container">
<header class="driver-search-heading"><h1 data-ar="ابحث عن سائقك الشهري" data-en="Find Your Monthly Driver">ابحث عن سائقك الشهري</h1><p data-ar="اختر الحي والجدول، ثم قارن السائقين." data-en="Choose your district and schedule, then compare drivers.">اختر الحي والجدول، ثم قارن السائقين.</p></header>
<details class="service-search-panel" data-service-search-panel @if(!$showResults || $errors->any()) open @endif>
<summary>
@if($showResults)
<div class="service-search-summary"><strong><span data-ar="{{ $pricing->districts()[$service['district_id']]['ar'] }}" data-en="{{ $pricing->districts()[$service['district_id']]['en'] }}">{{ $pricing->districts()[$service['district_id']]['ar'] }}</span> <span data-ar="←" data-en="→" aria-hidden="true">←</span> <span data-ar="{{ $pricing->destinations()[$service['destination_id']][0] }}" data-en="{{ $pricing->destinations()[$service['destination_id']][1] }}">{{ $pricing->destinations()[$service['destination_id']][0] }}</span></strong><small><span class="service-period"><bdi dir="ltr" data-period-start data-ar="{{ str_replace('/', chr(92), \Carbon\Carbon::parse($service['start_date'])->format('Y/m/d')) }}" data-en="{{ \Carbon\Carbon::parse($service['start_date'])->format('d/m/Y') }}">{{ str_replace('/', chr(92), \Carbon\Carbon::parse($service['start_date'])->format('Y/m/d')) }}</bdi><span aria-hidden="true">—</span><bdi dir="ltr" data-period-end data-ar="{{ str_replace('/', chr(92), \Carbon\Carbon::parse($service['end_date'])->format('Y/m/d')) }}" data-en="{{ \Carbon\Carbon::parse($service['end_date'])->format('d/m/Y') }}">{{ str_replace('/', chr(92), \Carbon\Carbon::parse($service['end_date'])->format('Y/m/d')) }}</bdi></span> · <span data-ar="{{ count($service['days']) }} أيام خدمة أسبوعيًا" data-en="{{ count($service['days']) }} service days per week">{{ count($service['days']) }} أيام خدمة أسبوعيًا</span>
@php($uniform=collect($service['days'])->map(fn($d)=>$d['pickup'].'–'.$d['return'])->unique())
@if($uniform->count()===1) · <span class="service-time"><bdi dir="ltr" data-time-start>{{ explode("–", $uniform->first())[0] }}</bdi><span aria-hidden="true">–</span><bdi dir="ltr" data-time-end>{{ explode("–", $uniform->first())[1] }}</bdi></span>@else · <span data-ar="أوقات مخصصة" data-en="Custom times">أوقات مخصصة</span>@endif
</small></div><span class="service-edit-link" data-ar="تعديل البحث" data-en="Edit search">تعديل البحث</span>
@else
<strong data-ar="تفاصيل الخدمة" data-en="Service details">تفاصيل الخدمة</strong>
@endif
</summary>
<form method="POST" action="{{ route('drivers.service') }}" class="ai-search-form compact-search-form">@csrf
@include('pricing.service-fields',['compact'=>true])
<button class="btn btn-primary" type="submit" data-ar="عرض السائقين والأسعار" data-en="Show drivers and prices">عرض السائقين والأسعار</button>
</form>
</details>
@if($showResults)
<section data-priced-driver-results aria-label="Matching drivers">
<div class="matched-results-heading"><h2><span data-ar="السائقون المطابقون:" data-en="Matching drivers:">السائقون المطابقون:</span> <b data-driver-count>{{ $drivers->count() }}</b></h2>
@if($drivers->isNotEmpty())<label><span data-ar="الترتيب" data-en="Sort by">الترتيب</span><select data-match-sort><option value="recommended" data-ar="الأنسب" data-en="Recommended">الأنسب</option><option value="price" data-ar="الأقل سعرًا" data-en="Lowest price">الأقل سعرًا</option><option value="rating" data-ar="الأعلى تقييمًا" data-en="Highest rated">الأعلى تقييمًا</option></select></label>@endif
</div>
@if($drivers->isEmpty())
<div class="matching-empty-state"><i data-lucide="search" aria-hidden="true"></i><h2 data-ar="لا يوجد سائق مطابق لشروط بحثك" data-en="No drivers match your search">لا يوجد سائق مطابق لشروط بحثك</h2><button type="button" class="btn btn-outline" data-edit-service-search data-ar="تعديل البحث" data-en="Edit search">تعديل البحث</button></div>
@else
<div class="matched-driver-grid" data-matched-driver-list>
@foreach($drivers as $driver)
<article class="matched-driver-card {{ $driver['suitable']?'is-suitable':'' }}" data-driver-card data-suitable="{{ $driver['suitable']?'1':'0' }}" data-price="{{ $driver['price'] }}" data-rating="{{ $driver['rating'] }}" data-rank="{{ $loop->index }}">
<header><img loading="lazy" decoding="async" src="{{ $driver['photo'] }}" alt="" onerror="this.onerror=null;this.src='{{ asset('images/driver-placeholder.svg') }}'"><div><h2>{{ $driver['name'] }}</h2><span class="matched-verified"><i data-lucide="badge-check" aria-hidden="true"></i><span  data-ar="سائق موثق" data-en="Verified driver">سائق موثق</span></span><p>@if($driver['reviews']===0)<i data-lucide="star" aria-hidden="true"></i><small data-ar="سائق جديد · لا توجد تقييمات بعد" data-en="New driver · No reviews yet">سائق جديد · لا توجد تقييمات بعد</small>@else★ {{ $driver['rating'] }} <small>({{ $driver['reviews'] }} <span data-ar="تقييم" data-en="reviews">تقييم</span>)</small>@endif</p></div></header>
<p class="matched-vehicle"><i data-lucide="car-front" aria-hidden="true"></i><small data-ar="المركبة:" data-en="Vehicle:">المركبة:</small> <span>{{ $driver['vehicle'] }}</span></p>
<p class="matched-vehicle matched-district"><i data-lucide="map-pin" aria-hidden="true"></i><small data-ar="منطقة الخدمة:" data-en="Service area:">منطقة الخدمة:</small> <span>{{ $driver['area'] }}</span></p>
@if($driver['schedule']->isNotEmpty())@include('pricing.driver-card-times')@endif
<p class="matched-vehicle matched-capacity"><i data-lucide="users" aria-hidden="true"></i><small data-ar="المقاعد المتاحة:" data-en="Available seats:">المقاعد المتاحة:</small> <span>{{ $driver['available_seats'] }}</span></p>
@if($driver['quote'])
<div class="matched-price"><i data-lucide="wallet" aria-hidden="true"></i><small data-ar="سعر الاشتراك الشهري" data-en="Monthly subscription price">سعر الاشتراك الشهري</small><strong><bdi dir="ltr">{{ number_format($driver['price'], $driver['price']==floor($driver['price'])?0:2) }}</bdi><small data-ar="ر.س" data-en="SAR">ر.س</small><span class="price-per-month" data-ar="/ شهر" data-en="/ month">/ شهر</span></strong><span class="matched-price-caption" data-ar="السعر المقترح لطلبك" data-en="Proposed price for your request">السعر المقترح لطلبك</span>
@if(abs($driver['quote']['period_amount_sar']-$driver['price'])>=0.005)<p><span data-ar="إجمالي الفترة:" data-en="Period total:">إجمالي الفترة:</span> <b>{{ number_format($driver['quote']['period_amount_sar'],2) }} SAR</b></p>@endif
</div>
@else<div class="matched-price"><small data-ar="السعر غير متاح حاليًا" data-en="Price currently unavailable">السعر غير متاح حاليًا</small></div>@endif
<div class="matched-driver-actions"><a class="btn btn-outline" href="{{ auth()->user()?->role==='student'?route('student.driver.show',$driver['id']):route('drivers.show',$driver['id']) }}" data-ar="عرض التفاصيل" data-en="View details">عرض التفاصيل</a>
@if(in_array($driver['subscription_status'],['accepted','active']))<a class="btn driver-request" href="{{ route('student.page','subscription') }}" data-ar="عرض اشتراكي" data-en="My subscription">عرض اشتراكي</a>
@elseif($driver['subscription_status']==='pending')<a class="btn driver-request" href="{{ route('student.page','history') }}" data-ar="طلبي قيد المراجعة" data-en="Request pending">طلبي قيد المراجعة</a>
@elseif($driver['suitable'])<a class="btn driver-request" href="{{ auth()->user()?->role==='student'?route('student.subscribe',$driver['id']):route('login') }}" data-ar="طلب اشتراك" data-en="Request">طلب اشتراك</a>
@else<span class="btn driver-request disabled" aria-disabled="true" data-ar="غير متاح لطلبك" data-en="Unavailable for this request">غير متاح لطلبك</span>@endif
</div></article>
@endforeach
</div>
<p class="matched-price-note" data-ar="الأسعار تقديرات تجريبية. راجع التفاصيل قبل الطلب؛ يلتزم السائق بالسعر عند القبول." data-en="Prices are experimental estimates. Review the details before requesting; the driver commits to the price on acceptance.">الأسعار تقديرات تجريبية. راجع التفاصيل قبل الطلب؛ يلتزم السائق بالسعر عند القبول.</p>
@endif
</section>
@endif
</div></section>
@endsection
@section('footer')
<footer class="compact-search-footer"><span>© {{ date('Y') }} My Monthly Driver</span><a href="{{ route('home') }}" data-ar="الرئيسية" data-en="Home">الرئيسية</a><button type="button" class="language-toggle" data-language-toggle><span data-language-label>English</span></button></footer>
@endsection
