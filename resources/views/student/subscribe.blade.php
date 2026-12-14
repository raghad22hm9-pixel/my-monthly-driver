@extends('layouts.dashboard')
@section('title','Subscription')
@section('page-title')<span data-ar="طلب اشتراك" data-en="Subscription request">طلب اشتراك</span>@endsection
@section('content')
<div class="student-page-wrap ai-subscribe">
<header class="student-page-heading"><h1><span data-ar="الاشتراك مع" data-en="Subscribe with">الاشتراك مع</span> {{ $driver['name'] }}</h1><a class="btn btn-outline" href="{{ route('student.drivers.index') }}" data-ar="البحث عن سائق" data-en="Find drivers">البحث عن سائق</a></header>
@if($subscriptionStatus)
<article class="student-card"><p data-ar="لديك طلب أو اشتراك قائم مع هذا السائق." data-en="You already have a request or subscription with this driver.">لديك طلب أو اشتراك قائم مع هذا السائق.</p><a href="{{ route('student.page','history') }}" data-ar="عرض طلباتي" data-en="View my requests">عرض طلباتي</a></article>
@else
<article class="student-card"><h2 data-ar="تفاصيل الخدمة والسعر" data-en="Service details and price">تفاصيل الخدمة والسعر</h2>
@if($availabilities->isNotEmpty())
<details class="ai-availability" open><summary data-ar="مواعيد رحلة السائق — يجب أن يطابقها طلبك" data-en="Driver trip times — your request must match">مواعيد رحلة السائق — يجب أن يطابقها طلبك</summary><ul>
@foreach($availabilities->where('is_available',true) as $slot)<li><span data-ar="{{ ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'][$slot->day_of_week] }}" data-en="{{ ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][$slot->day_of_week] }}">{{ ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'][$slot->day_of_week] }}</span> <b dir="ltr">{{ substr($slot->start_time,0,5) }} – {{ substr($slot->end_time,0,5) }}</b></li>@endforeach</ul></details>
@endif
<form method="POST" action="{{ route('student.subscribe.store',$driver['id']) }}" class="form-stack" data-ai-subscription>@csrf
@include('pricing.service-fields')
<div class="profile-fields"><label><span data-ar="عنوان الالتقاط أو نقطة التجمع" data-en="Pickup address or meeting point">عنوان الالتقاط أو نقطة التجمع</span><input name="pickup_location" value="{{ old('pickup_location',$form['pickup_location']??auth()->user()->location) }}" required maxlength="255"></label>
<label><span data-ar="طريقة الدفع بعد قبول السائق" data-en="Payment method after driver acceptance">طريقة الدفع بعد قبول السائق</span><select name="payment_method" required><option value="bank_transfer" @selected(old('payment_method',$form['payment_method']??'bank_transfer')==='bank_transfer') data-ar="تحويل بنكي" data-en="Bank transfer">تحويل بنكي</option><option value="cash" @selected(old('payment_method',$form['payment_method']??'bank_transfer')==='cash') data-ar="نقدًا" data-en="Cash">نقدًا</option></select></label></div>
<button type="submit" name="intent" value="preview" class="btn btn-outline" data-ar="مراجعة السعر" data-en="Review price">مراجعة السعر</button>
@if($quote)
<section class="ai-price-review" data-ai-price-review>@include('pricing.price')
<p><span data-ar="مسافة مرجع الحي: ذهاب" data-en="District reference distance: outbound">مسافة مرجع الحي: ذهاب</span> {{ number_format($quote['months'][0]['calculation_context']['reference']['outbound_km'],1) }} km · <span data-ar="عودة" data-en="return">عودة</span> {{ number_format($quote['months'][0]['calculation_context']['reference']['return_km'],1) }} km</p>
<p data-ar="المسافة مرجع بين الحي والوجهة وليست قياسًا من باب المنزل. تقديرات التجميع والتشغيل منفصلة عنها." data-en="Distances are district-to-destination references, not measurements from your doorstep. Pickup and operating estimates are separate.">المسافة مرجع بين الحي والوجهة وليست قياسًا من باب المنزل. تقديرات التجميع والتشغيل منفصلة عنها.</p>
@if(count($quote['months'])>1)<details><summary data-ar="تفصيل مبلغ الفترة حسب الشهر" data-en="Period amount by month">تفصيل مبلغ الفترة حسب الشهر</summary><ul>@foreach($quote['months'] as $month)<li>{{ substr($month['input_snapshot']['start_date'],0,7) }}: {{ number_format($month['contract_period_halalas']/100,2) }} SAR · {{ $month['service_days'] }}/{{ $month['nominal_service_days'] }} <span data-ar="يوم خدمة" data-en="service days">يوم خدمة</span></li>@endforeach</ul></details>@endif
<input type="hidden" name="quote_token" value="{{ $quoteToken }}">
<label class="ai-consent"><input type="checkbox" name="accept_price" value="1"><span data-ar="راجعت تفاصيل الخدمة والسعر الشهري وإجمالي الفترة وأوافق على إرسال الطلب. لا يُطلب دفع الآن." data-en="I reviewed the service, monthly price and period total and agree to send the request. No payment is collected now.">راجعت تفاصيل الخدمة والسعر الشهري وإجمالي الفترة وأوافق على إرسال الطلب. لا يُطلب دفع الآن.</span></label>
<button type="submit" name="intent" value="send" class="btn btn-primary" data-ar="إرسال طلب الاشتراك بهذا السعر" data-en="Send request at this price">إرسال طلب الاشتراك بهذا السعر</button>
</section>@endif
</form></article>@endif
</div>
@endsection
