@if($quote??null)
<div class="ai-quote">
    <span data-ar="سعر الاشتراك الشهري المحسوب بالذكاء الاصطناعي" data-en="AI-calculated monthly subscription price">سعر الاشتراك الشهري المحسوب بالذكاء الاصطناعي</span>
    <strong>{{ number_format($quote['monthly_price_sar'],2) }} <small>SAR</small></strong>
    <p><span data-ar="إجمالي الفترة المطلوبة:" data-en="Total for the requested period:">إجمالي الفترة المطلوبة:</span> <b>{{ number_format($quote['period_amount_sar'],2) }} SAR</b></p>
    <small data-ar="تقدير تجريبي من النموذج، يصبح السعر المتفق عليه عند قبول الطلب. لا يتغير حسب عدد المشتركات أو ترتيب انضمامهن." data-en="Experimental model estimate; it becomes the agreed price when the request is accepted. It does not change with enrollment or joining order.">تقدير تجريبي من النموذج، يصبح السعر المتفق عليه عند قبول الطلب. لا يتغير حسب عدد المشتركات أو ترتيب انضمامهن.</small>
</div>
@else
<p data-ar="أدخل تفاصيل الخدمة لعرض سعر الاشتراك." data-en="Enter the service details to see the subscription price.">أدخل تفاصيل الخدمة لعرض سعر الاشتراك.</p>
@endif
