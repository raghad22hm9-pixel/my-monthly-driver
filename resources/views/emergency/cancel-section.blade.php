<section class="emergency-cancel-report report-cancel-footer">
<h3><i data-lucide="circle-alert" aria-hidden="true"></i><span data-ar="إلغاء البلاغ" data-en="Cancel report">إلغاء البلاغ</span></h3>
<form method="POST" action="{{ route('driver.emergency.cancel',$case) }}">@csrf
<label><input type="checkbox" name="confirm_original_service" value="1" required><span data-ar="أؤكد أنني سأنفذ الرحلة لجميع المشتركات بنفسي. سيُلغى طلب البديل ويصل تحديث للمتأثرين." data-en="I confirm I will operate the trip for all affected students myself. Replacement coverage will be cancelled and affected users notified.">أؤكد أنني سأنفذ الرحلة لجميع المشتركات بنفسي. سيُلغى طلب البديل ويصل تحديث للمتأثرين.</span></label>
<button class="btn btn-outline" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i><span data-ar="تأكيد إلغاء البلاغ" data-en="Confirm report cancellation">تأكيد إلغاء البلاغ</span></button>
</form></section>
