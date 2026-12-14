@if($request->pricing_snapshot)
<div class="ai-driver-commitment">
    <p><span data-ar="الحد الأدنى الاقتصادي التقديري:" data-en="Estimated economic minimum:">الحد الأدنى الاقتصادي التقديري:</span> <b>{{ $request->pricing_snapshot['minimum_students'] }}</b>
    <span data-ar="من سعة" data-en="of capacity">من سعة</span> {{ $request->pricing_snapshot['passenger_capacity'] }}.
    <span data-ar="هذا ليس عدد المشتركات الفعلي، ولا يشترط اكتماله." data-en="This is not actual enrollment and is not an enrollment prerequisite.">هذا ليس عدد المشتركات الفعلي، ولا يشترط اكتماله.</span></p>
    <p><span data-ar="إجمالي الفترة المستحق:" data-en="Total due for the period:">إجمالي الفترة المستحق:</span> {{ number_format($request->period_amount,2) }} SAR</p>
    <details><summary data-ar="كيف حُسب الحد الاقتصادي؟" data-en="How was the economic minimum calculated?">كيف حُسب الحد الاقتصادي؟</summary>
        <p data-ar="تكاليف التشغيل وأجر العمل والاحتياطي والربح تقديرات مسبقة، وليست فواتير فعلية. يحسب العدد بتقريب التكلفة المطلوبة ÷ إيراد المقعد إلى العدد الصحيح الأعلى." data-en="Operating costs, work compensation, reserve and profit are configured estimates, not actual invoices. Minimum enrollment is required cost divided by seat revenue, rounded up.">تكاليف التشغيل وأجر العمل والاحتياطي والربح تقديرات مسبقة، وليست فواتير فعلية. يحسب العدد بتقريب التكلفة المطلوبة ÷ إيراد المقعد إلى العدد الصحيح الأعلى.</p>
        @foreach($request->pricing_snapshot['months'] as $month)<p>{{ substr($month['input_snapshot']['start_date'],0,7) }}: <span data-ar="المطلوب لتشغيل الفترة" data-en="Required period revenue">المطلوب لتشغيل الفترة</span> {{ number_format($month['calculation_context']['costs']['required_period_halalas']/100,2) }} SAR ÷ {{ number_format($month['contract_period_halalas']/100,2) }} SAR = {{ $month['contract_minimum_students'] }} <span data-ar="مشتركات على الأقل" data-en="minimum students">مشتركات على الأقل</span></p>@endforeach
    </details>
    <label><input type="checkbox" name="accept_pricing_terms" value="1"><span data-ar="بقبول الطلب ألتزم بالسعر المعروض وأتحمل مسؤولية تشغيل الخدمة حتى لو لم يكتمل العدد الاقتصادي التقديري." data-en="By accepting, I commit to the displayed price and operating the service even below the estimated economic enrollment.">بقبول الطلب ألتزم بالسعر المعروض وأتحمل مسؤولية تشغيل الخدمة حتى لو لم يكتمل العدد الاقتصادي التقديري.</span></label>
</div>
@endif
