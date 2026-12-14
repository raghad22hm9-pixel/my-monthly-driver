<div class="page-heading"><h1 data-ar="الطوارئ" data-en="Emergency">الطوارئ</h1><p data-ar="تابعي تغطية رحلاتك عند تعذر السائق، وحالة التعويض إن تعذرت التغطية." data-en="Track replacement coverage when your driver is unavailable, and credits for uncovered trips.">تابعي تغطية رحلاتك عند تعذر السائق، وحالة التعويض إن تعذرت التغطية.</p></div>
@include('emergency.cases')
@if($emergencyReports->isEmpty())
<div class="student-card empty-state"><i data-lucide="shield-check" aria-hidden="true"></i><h2 data-ar="لا توجد حالات طوارئ" data-en="No emergency cases">لا توجد حالات طوارئ</h2><p data-ar="عند إبلاغ السائق عن تعذره ستظهر تفاصيل الرحلة وحالة البديل هنا، وسيصلك إشعار." data-en="If your driver reports unavailability, the affected trip and replacement status will appear here and you will receive a notification.">عند إبلاغ السائق عن تعذره ستظهر تفاصيل الرحلة وحالة البديل هنا، وسيصلك إشعار.</p></div>
@endif
