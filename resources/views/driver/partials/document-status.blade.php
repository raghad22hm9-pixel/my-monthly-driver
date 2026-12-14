@if(!$uploaded)
    <span class="document-status missing" data-ar="غير مرفوع" data-en="Missing">غير مرفوع</span>
@elseif($driver->verification_status === 'approved')
    <span class="document-status verified"><i data-lucide="shield-check"></i><span data-ar="موثّق" data-en="Verified">موثّق</span></span>
@else
    <span class="document-status pending" data-ar="قيد المراجعة" data-en="Under review">قيد المراجعة</span>
@endif
